<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;

/**
 * A sending made on your account, as returned by GET /history
 * (https://api.oxisms.com/doc/#/history/get_history).
 */
class HistoryEntry extends ApiObject
{

    /** A campaign, sent from the OxiSMS software or from the OxiSMS web application. */
    public const TYPE_CAMPAIGN = "Campaign";

    /** A sending made by your own program through the API. */
    public const TYPE_API = "API";

    /** Sent from the OxiSMS software installed on a computer. */
    public const SOURCE_SOFTWARE = "SOFTWARE";

    /** Sent from the OxiSMS web application (sms.oxemis.com). */
    public const SOURCE_APP = "APP";

    /** Sent by your own program through the API. */
    public const SOURCE_API = "API";

    private string $sendingId = "";
    private ?DateTime $sentOn = null;
    private ?DateTime $scheduledDate = null;
    private ?string $sender = null;
    private int $totalRecipients = 0;
    private float $totalCost = 0.0;
    private string $campaign = "";
    private string $sampleMessage = "";
    private ?string $type = null;
    private ?string $source = null;
    private bool $api = false;

    /** Unique ID of the sending. */
    public function getSendingId(): string
    {
        return $this->sendingId;
    }

    protected function setSendingId(mixed $value): void
    {
        $this->sendingId = self::toStr($value);
    }

    /**
     * When OxiSMS received the sending (not when the messages were delivered: see TrackingAPI).
     */
    public function getSentOn(): ?DateTime
    {
        return $this->sentOn;
    }

    protected function setSentOn(mixed $value): void
    {
        $this->sentOn = self::toDateTime($value);
    }

    /** Scheduled date and time, or null if the sending was not scheduled. */
    public function getScheduledDate(): ?DateTime
    {
        return $this->scheduledDate;
    }

    protected function setScheduledDate(mixed $value): void
    {
        $this->scheduledDate = self::toDateTime($value);
    }

    /** Sender of the messages, if one was given. */
    public function getSender(): ?string
    {
        return $this->sender;
    }

    protected function setSender(mixed $value): void
    {
        $this->sender = self::toNullableStr($value);
    }

    /** Number of recipients. */
    public function getTotalRecipients(): int
    {
        return $this->totalRecipients;
    }

    protected function setTotalRecipients(mixed $value): void
    {
        $this->totalRecipients = self::toInt($value);
    }

    /** Total cost of the sending, in credits. */
    public function getTotalCost(): float
    {
        return $this->totalCost;
    }

    protected function setTotalCost(mixed $value): void
    {
        $this->totalCost = self::toFloat($value);
    }

    /** Name of the campaign ("API" if none was given). */
    public function getCampaign(): string
    {
        return $this->campaign;
    }

    protected function setCampaign(mixed $value): void
    {
        $this->campaign = self::toStr($value);
    }

    /** One of the messages of the sending (for a customized message, one of the versions). */
    public function getSampleMessage(): string
    {
        return $this->sampleMessage;
    }

    protected function setSampleMessage(mixed $value): void
    {
        $this->sampleMessage = self::toStr($value);
    }

    /** What the sending is: TYPE_CAMPAIGN or TYPE_API. */
    public function getType(): ?string
    {
        return $this->type;
    }

    protected function setType(mixed $value): void
    {
        $this->type = self::toNullableStr($value);
    }

    /** Which tool the sending was made with: SOURCE_SOFTWARE, SOURCE_APP or SOURCE_API. */
    public function getSource(): ?string
    {
        return $this->source;
    }

    protected function setSource(mixed $value): void
    {
        $this->source = self::toNullableStr($value);
    }

    /** True when the sending was made by your own program through the API (getType() is TYPE_API). */
    public function isAPI(): bool
    {
        return $this->api;
    }

    protected function setAPI(mixed $value): void
    {
        $this->api = self::toBool($value);
    }

}
