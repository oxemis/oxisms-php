<?php

namespace Oxemis\OxiSms\Http;

use JsonException;
use Oxemis\OxiSms\OxiSmsException;

/**
 * A successful (2xx) answer of the API: status, headers and body.
 *
 * @internal Used by the components of the library; its shape may change between versions.
 */
final class ApiResponse
{

    private int $statusCode;

    /** @var array<string, string> Header names in lower case => first value */
    private array $headers = [];

    private string $body;

    /**
     * @param int $statusCode
     * @param array<array-key, array<string>|string> $headers
     * @param string $body
     */
    public function __construct(int $statusCode, array $headers, string $body)
    {
        $this->statusCode = $statusCode;
        foreach ($headers as $name => $values) {
            $value = is_array($values) ? (string)reset($values) : $values;
            $this->headers[strtolower((string)$name)] = $value;
        }
        $this->body = $body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Value of a response header (name compared without case), or null if absent.
     */
    public function getHeader(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * True for "204 No Content" (or an empty body): the API has nothing to return.
     */
    public function isEmpty(): bool
    {
        return $this->statusCode === 204 || trim($this->body) === "";
    }

    /**
     * Decoded JSON body (objects as stdClass), or null for an empty answer.
     * A valid but "empty" JSON value ([], 0, false) is returned as is.
     *
     * @return mixed
     * @throws OxiSmsException If the body is not valid JSON (code 666).
     */
    public function json(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        try {
            return json_decode($this->body, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new OxiSmsException(
                "Invalid JSON answer from API : " . $this->body,
                OxiSmsException::CODE_INVALID_JSON,
                $e,
                null,
                null,
                $this->statusCode,
                $this->body
            );
        }
    }

}
