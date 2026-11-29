<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;

/**
 * A reply sent by one of your recipients, as returned by GET /replies
 * (https://api.oxisms.com/doc/#/tracking/get_replies). Only for messages sent with
 * Message::setAllowReply(true).
 */
class Reply extends ApiObject
{

    private string $sendingId = "";
    private string $token = "";
    private string $from = "";
    private string $message = "";
    private ?DateTime $receivedOn = null;

    /** Unique ID of the sending the reply answers. */
    public function getSendingId(): string
    {
        return $this->sendingId;
    }

    protected function setSendingId(mixed $value): void
    {
        $this->sendingId = self::toStr($value);
    }

    /** Unique ID of the message the reply answers. */
    public function getToken(): string
    {
        return $this->token;
    }

    protected function setToken(mixed $value): void
    {
        $this->token = self::toStr($value);
    }

    /** Phone number of the recipient who replied (MSISDN format, e.g. "33601020304"). */
    public function getFrom(): string
    {
        return $this->from;
    }

    protected function setFrom(mixed $value): void
    {
        $this->from = self::toStr($value);
    }

    /** Text of the reply. */
    public function getMessage(): string
    {
        return $this->message;
    }

    protected function setMessage(mixed $value): void
    {
        $this->message = self::toStr($value);
    }

    /** Date and time the reply was received. */
    public function getReceivedOn(): ?DateTime
    {
        return $this->receivedOn;
    }

    protected function setReceivedOn(mixed $value): void
    {
        $this->receivedOn = self::toDateTime($value);
    }

}
