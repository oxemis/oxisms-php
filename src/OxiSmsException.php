<?php

namespace Oxemis\OxiSms;

use Exception;
use Throwable;

/**
 * The only exception thrown by this library.
 *
 * - getCode()          : the error code sent by the API, which is the HTTP status (400, 401, 403, 404, 406...),
 *                        0 for a network error, 666 for an answer that is not valid JSON.
 * - getMessage()       : the message sent by the API (in English).
 * - getReason()        : a machine-readable reason, when the API gives one (e.g. "UNKNOWN_MERGE_FIELDS"
 *                        when a merge field of the message is missing for some recipients).
 * - getDetails()       : the details that come with the reason (e.g. for "UNKNOWN_MERGE_FIELDS":
 *                        a list of ["Field" => "FirstName", "MissingFor" => 12]).
 * - getHttpStatus()    : the HTTP status of the response (null for a network error).
 * - getResponseBody()  : the raw body of the response (null for a network error).
 * - getPrevious()      : for a network error (DNS, timeout, connection refused), the original exception.
 */
class OxiSmsException extends Exception
{

    /** Reason sent by /send and /cost when the message uses merge fields that some recipients lack. */
    public const REASON_UNKNOWN_MERGE_FIELDS = "UNKNOWN_MERGE_FIELDS";

    /** Code used when the API answered something that is not valid JSON. */
    public const CODE_INVALID_JSON = 666;

    private ?string $reason;

    /** @var array<mixed>|null */
    private ?array $details;

    private ?int $httpStatus;

    private ?string $responseBody;

    /**
     * @param string            $message      Message of the error.
     * @param int               $code         Error code (HTTP status for API errors, 0 for network errors).
     * @param Throwable|null    $previous     Original exception (network errors).
     * @param string|null       $reason       Machine-readable reason sent by the API ("Reason" field).
     * @param array<mixed>|null $details      Details sent by the API ("Details" field).
     * @param int|null          $httpStatus   HTTP status of the response (null if no response).
     * @param string|null       $responseBody Raw body of the response (null if no response).
     */
    public function __construct(
        string     $message = "",
        int        $code = 0,
        ?Throwable $previous = null,
        ?string    $reason = null,
        ?array     $details = null,
        ?int       $httpStatus = null,
        ?string    $responseBody = null
    )
    {
        parent::__construct($message, $code, $previous);
        $this->reason = $reason;
        $this->details = $details;
        $this->httpStatus = $httpStatus;
        $this->responseBody = $responseBody;
    }

    /**
     * Machine-readable reason of the error, when the API gives one (see the REASON_* constants).
     *
     * @return string|null
     */
    public function getReason(): ?string
    {
        return $this->reason;
    }

    /**
     * Details that come with the reason (decoded JSON, as associative arrays), or null.
     *
     * @return array<mixed>|null
     */
    public function getDetails(): ?array
    {
        return $this->details;
    }

    /**
     * HTTP status of the response, or null if no response was received (network error).
     *
     * @return int|null
     */
    public function getHttpStatus(): ?int
    {
        return $this->httpStatus;
    }

    /**
     * Raw body of the response, or null if no response was received (network error).
     *
     * @return string|null
     */
    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }

    /**
     * True if no answer was received from the API (DNS error, timeout, connection refused...).
     *
     * @return bool
     */
    public function isNetworkError(): bool
    {
        return $this->httpStatus === null && $this->getPrevious() instanceof \GuzzleHttp\Exception\GuzzleException;
    }

}
