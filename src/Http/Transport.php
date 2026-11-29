<?php

namespace Oxemis\OxiSms\Http;

use DateTimeImmutable;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\HandlerStack;
use InvalidArgumentException;
use JsonException;
use Oxemis\OxiSms\Configuration;
use Oxemis\OxiSms\OxiSmsException;
use Psr\Http\Message\ResponseInterface;

/**
 * The single HTTP client shared by all the components of an OxiSmsClient.
 *
 * - "Authorization: Basic <base64(login:password)>" on every request;
 * - errors (4xx, 5xx) and network failures become an OxiSmsException;
 * - "429 Too Many Requests" is retried (max_retries times), waiting for Retry-After.
 *
 * @internal Use the *API components of OxiSmsClient instead.
 */
final class Transport
{

    /** Longest wait accepted on a 429, in seconds: beyond, the error is thrown at once. */
    private const MAX_RETRY_AFTER = 60;

    /** Options accepted by the constructor of OxiSmsClient. */
    public const OPTIONS = ["base_url", "timeout", "connect_timeout", "max_retries", "user_agent", "handler"];

    private GuzzleClient $http;
    private string $baseUrl;
    private int $maxRetries;

    /**
     * @param string $authorization Value of the Authorization header.
     * @param string $userAgent     Value of the User-Agent header.
     * @param array<string, mixed> $options See OxiSmsClient::__construct().
     */
    public function __construct(string $authorization, string $userAgent, array $options = [])
    {
        foreach (array_keys($options) as $name) {
            if (!in_array($name, self::OPTIONS, true)) {
                throw new InvalidArgumentException("Unknown option '$name' (accepted: " . implode(", ", self::OPTIONS) . ").");
            }
        }

        $baseUrl = $options["base_url"] ?? ("https://" . Configuration::MAIN_URL);
        if (!is_string($baseUrl) || $baseUrl === "") {
            throw new InvalidArgumentException("Option 'base_url' must be a non-empty string.");
        }
        $this->baseUrl = rtrim($baseUrl, "/");

        $maxRetries = $options["max_retries"] ?? Configuration::DEFAULT_MAX_RETRIES;
        if (!is_int($maxRetries) || $maxRetries < 0) {
            throw new InvalidArgumentException("Option 'max_retries' must be a positive integer.");
        }
        $this->maxRetries = $maxRetries;

        $config = [
            "http_errors" => false,
            "timeout" => self::number($options, "timeout", Configuration::DEFAULT_TIMEOUT),
            "connect_timeout" => self::number($options, "connect_timeout", Configuration::DEFAULT_CONNECT_TIMEOUT),
            "headers" => [
                "User-Agent" => $userAgent,
                "Authorization" => $authorization,
                "Accept" => "application/json",
            ],
        ];
        if (isset($options["handler"])) {
            if (!($options["handler"] instanceof HandlerStack) && !is_callable($options["handler"])) {
                throw new InvalidArgumentException("Option 'handler' must be a Guzzle HandlerStack or a callable.");
            }
            $config["handler"] = $options["handler"];
        }

        $this->http = new GuzzleClient($config);
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Run a request and return the successful answer.
     *
     * @param string $method HTTP verb (GET, POST, DELETE).
     * @param string $route  Path of the route, e.g. "/user".
     * @param array<string, scalar|null> $query Query parameters (null values are not sent).
     * @param string|null $body Raw body.
     * @param string|null $contentType Content-Type of the body.
     * @return ApiResponse
     * @throws OxiSmsException On an API error (4xx, 5xx) or a network error.
     */
    public function request(string $method, string $route, array $query = [], ?string $body = null, ?string $contentType = null): ApiResponse
    {
        $options = [];
        $query = array_filter($query, static fn($value) => $value !== null);
        if (count($query) > 0) {
            $options["query"] = array_map(static fn($value) => is_bool($value) ? ($value ? "1" : "0") : (string)$value, $query);
        }
        if ($body !== null) {
            $options["body"] = $body;
            if ($contentType !== null) {
                $options["headers"] = ["Content-Type" => $contentType];
            }
        }

        $attempt = 0;
        while (true) {
            try {
                $response = $this->http->request($method, $this->baseUrl . $route, $options);
            } catch (GuzzleException $e) {
                // DNS, timeout, connection refused... : no answer at all
                throw new OxiSmsException("Network error while calling the OxiSMS API: " . $e->getMessage(), 0, $e);
            }

            $status = $response->getStatusCode();
            if ($status === 429 && $attempt < $this->maxRetries) {
                $wait = $this->retryAfter($response);
                if ($wait !== null) {
                    $attempt++;
                    if ($wait > 0) {
                        usleep((int)round($wait * 1000000));
                    }
                    continue;
                }
            }

            if ($status >= 400) {
                throw self::exceptionFromResponse($response);
            }

            return new ApiResponse($status, $response->getHeaders(), (string)$response->getBody());
        }
    }

    /**
     * Run a request with a JSON body ("Content-Type: application/json").
     *
     * @param array<string, scalar|null> $query
     * @throws OxiSmsException
     */
    public function requestJson(string $method, string $route, mixed $payload, array $query = []): ApiResponse
    {
        try {
            $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new OxiSmsException("Unable to encode the request as JSON: " . $e->getMessage(), 0, $e);
        }
        return $this->request($method, $route, $query, $body, "application/json");
    }

    /**
     * Seconds to wait before retrying a 429, or null if the wait is too long to retry.
     */
    private function retryAfter(ResponseInterface $response): ?float
    {
        $header = trim($response->getHeaderLine("Retry-After"));
        if ($header === "") {
            $wait = 1.0;
        } elseif (is_numeric($header)) {
            $wait = max(0.0, (float)$header);
        } else {
            try {
                $date = new DateTimeImmutable($header);
                $wait = max(0.0, (float)($date->getTimestamp() - time()));
            } catch (\Exception) {
                $wait = 1.0;
            }
        }
        return ($wait > self::MAX_RETRY_AFTER) ? null : $wait;
    }

    /**
     * Error answer of the API ({"Code": 400, "Message": "...", "Reason": "...", "Details": [...]}).
     */
    private static function exceptionFromResponse(ResponseInterface $response): OxiSmsException
    {
        $status = $response->getStatusCode();
        $body = (string)$response->getBody();

        $message = trim($status . " " . $response->getReasonPhrase());
        $code = $status;
        $reason = null;
        $details = null;

        $json = json_decode($body, true);
        if (is_array($json)) {
            if (isset($json["Message"]) && is_scalar($json["Message"]) && (string)$json["Message"] !== "") {
                $message = (string)$json["Message"];
            }
            if (isset($json["Code"]) && is_numeric($json["Code"])) {
                $code = (int)$json["Code"];
            }
            if (isset($json["Reason"]) && is_scalar($json["Reason"])) {
                $reason = (string)$json["Reason"];
            }
            if (isset($json["Details"]) && is_array($json["Details"])) {
                $details = $json["Details"];
            }
        }

        return new OxiSmsException($message, $code, null, $reason, $details, $status, $body);
    }

    /**
     * @param array<string, mixed> $options
     */
    private static function number(array $options, string $name, float|int $default): float|int
    {
        $value = $options[$name] ?? $default;
        if (!is_int($value) && !is_float($value)) {
            throw new InvalidArgumentException("Option '$name' must be a number of seconds.");
        }
        return $value;
    }

}
