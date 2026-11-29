<?php

namespace Oxemis\OxiSms\Components;

use DateTimeInterface;
use Oxemis\OxiSms\Http\ApiResponse;
use Oxemis\OxiSms\Http\Transport;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;

/**
 * Base class of the *API components. All the components of a client share its HTTP client.
 */
abstract class Component
{

    private Transport $transport;

    /**
     * @param OxiSmsClient $apiClient
     */
    public function __construct(OxiSmsClient $apiClient)
    {
        $this->transport = $apiClient->getTransport();
    }

    /**
     * Run a request and return the decoded JSON answer.
     *
     * @param string $verb HTTP Verb (GET POST DELETE...)
     * @param string $route Subroute of the component (/user for example)
     * @param array<string, scalar|null>|null $parameters HTTP query parameters
     * @param string|null $body Raw body of the request (sent as JSON)
     * @return mixed Object (stdClass), array, scalar, or null for "204 No Content"
     * @throws OxiSmsException
     */
    protected function request(string $verb, string $route, ?array $parameters = null, ?string $body = null)
    {
        return $this->transport->request($verb, $route, $parameters ?? [], $body, is_null($body) ? null : "application/json")->json();
    }

    /**
     * Run a request and return the whole answer (status, headers, raw body).
     *
     * @param array<string, scalar|null> $query
     * @throws OxiSmsException
     */
    protected function call(string $verb, string $route, array $query = []): ApiResponse
    {
        return $this->transport->request($verb, $route, $query);
    }

    /**
     * Run a request with a JSON body and return the whole answer.
     *
     * @param array<string, scalar|null> $query
     * @throws OxiSmsException
     */
    protected function callJson(string $verb, string $route, mixed $payload, array $query = []): ApiResponse
    {
        return $this->transport->requestJson($verb, $route, $payload, $query);
    }

    /**
     * Date as sent to the API (RFC 3339, e.g. "2026-11-01T00:00:00+01:00"), or null.
     */
    protected static function formatDate(?DateTimeInterface $date): ?string
    {
        return is_null($date) ? null : $date->format(DateTimeInterface::RFC3339);
    }

    /**
     * Phone numbers given as an array or as a string separated by ';', cleaned.
     *
     * @param array<mixed>|string $phoneNumbers
     * @return list<string>
     */
    protected static function phoneNumberList(array|string $phoneNumbers): array
    {
        if (is_string($phoneNumbers)) {
            $phoneNumbers = explode(";", $phoneNumbers);
        }
        $list = [];
        foreach ($phoneNumbers as $phoneNumber) {
            if (is_scalar($phoneNumber)) {
                $phoneNumber = trim((string)$phoneNumber);
                if ($phoneNumber !== "") {
                    $list[] = $phoneNumber;
                }
            }
        }
        return $list;
    }

}
