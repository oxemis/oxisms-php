<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;

/**
 * Delivery status of one message, as returned by GET /status
 * (https://api.oxisms.com/doc/#/tracking/get_status).
 */
class MessageStatus extends ApiObject
{

    /** The message reached the handset. */
    public const STATE_DELIVERED = "delivered";

    /** The message is still on its way (including messages with no delivery receipt yet, and scheduled ones). */
    public const STATE_PENDING = "pending";

    /** The message will not be delivered. */
    public const STATE_FAILED = "failed";

    /** The status could not be classified (e.g. a cancelled scheduling). */
    public const STATE_UNKNOWN = "unknown";

    private string $sendingId = "";
    private string $token = "";
    private ?string $sender = null;
    private string $recipient = "";
    private string $message = "";
    private ?int $statusCode = null;
    private ?string $statusDesc = null;
    private ?string $statusDescFr = null;
    private string $statusState = self::STATE_UNKNOWN;
    private ?DateTime $statusUpdatedOn = null;
    private ?DateTime $sentOn = null;
    private ?DateTime $scheduledDate = null;

    /** Unique ID of the sending (returned by SendAPI::send()). */
    public function getSendingId(): string
    {
        return $this->sendingId;
    }

    protected function setSendingId(mixed $value): void
    {
        $this->sendingId = self::toStr($value);
    }

    /** Unique ID of the message (SendingRecipient::getToken() in the answer of send()). */
    public function getToken(): string
    {
        return $this->token;
    }

    protected function setToken(mixed $value): void
    {
        $this->token = self::toStr($value);
    }

    /** Sender of the message, if one was given. */
    public function getSender(): ?string
    {
        return $this->sender;
    }

    protected function setSender(mixed $value): void
    {
        $this->sender = self::toNullableStr($value);
    }

    /** Phone number of the recipient (MSISDN format, e.g. "33601020304"). */
    public function getRecipient(): string
    {
        return $this->recipient;
    }

    protected function setRecipient(mixed $value): void
    {
        $this->recipient = self::toStr($value);
    }

    /** Text sent. */
    public function getMessage(): string
    {
        return $this->message;
    }

    protected function setMessage(mixed $value): void
    {
        $this->message = self::toStr($value);
    }

    /** Detailed code of the status (see TrackingAPI::getStatusList()). Prefer getStatusState(). */
    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    protected function setStatusCode(mixed $value): void
    {
        $this->statusCode = self::toNullableInt($value);
    }

    /** Description of the status, in English. */
    public function getStatusDesc(): ?string
    {
        return $this->statusDesc;
    }

    protected function setStatusDesc(mixed $value): void
    {
        $this->statusDesc = self::toNullableStr($value);
    }

    /** Description of the status, in French. */
    public function getStatusDescFr(): ?string
    {
        return $this->statusDescFr;
    }

    protected function setStatusDescFr(mixed $value): void
    {
        $this->statusDescFr = self::toNullableStr($value);
    }

    /**
     * Meaning of the status: one of the STATE_* constants ("delivered", "pending", "failed", "unknown").
     */
    public function getStatusState(): string
    {
        return $this->statusState;
    }

    protected function setStatusState(mixed $value): void
    {
        $this->statusState = self::toStr($value, self::STATE_UNKNOWN);
    }

    public function isDelivered(): bool
    {
        return $this->statusState === self::STATE_DELIVERED;
    }

    public function isFailed(): bool
    {
        return $this->statusState === self::STATE_FAILED;
    }

    public function isPending(): bool
    {
        return $this->statusState === self::STATE_PENDING;
    }

    /** Date and time of the last status update, or null. */
    public function getStatusUpdatedOn(): ?DateTime
    {
        return $this->statusUpdatedOn;
    }

    protected function setStatusUpdatedOn(mixed $value): void
    {
        $this->statusUpdatedOn = self::toDateTime($value);
    }

    /** Date and time the message was sent, or null if it is still scheduled. */
    public function getSentOn(): ?DateTime
    {
        return $this->sentOn;
    }

    protected function setSentOn(mixed $value): void
    {
        $this->sentOn = self::toDateTime($value);
    }

    /** Scheduled date and time, or null if the message was not scheduled. */
    public function getScheduledDate(): ?DateTime
    {
        return $this->scheduledDate;
    }

    protected function setScheduledDate(mixed $value): void
    {
        $this->scheduledDate = self::toDateTime($value);
    }

}
