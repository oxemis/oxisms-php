<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;

/**
 * Delivery counters of one sending, as returned by GET /statistics
 * (https://api.oxisms.com/doc/#/tracking/get_statistics).
 *
 * The counters use the same states as MessageStatus::getStatusState(). Messages scheduled but not sent
 * yet are only counted in getNbScheduled().
 */
class SendingStatistics extends ApiObject
{

    private string $sendingId = "";
    private ?string $campaignId = null;
    private int $nbMessages = 0;
    private int $nbDelivered = 0;
    private int $nbFailed = 0;
    private int $nbPending = 0;
    private int $nbScheduled = 0;
    private int $nbCancelled = 0;
    private float $totalCost = 0.0;
    private ?DateTime $firstSentOn = null;
    private ?DateTime $lastStatusOn = null;

    /** Unique ID of the sending. */
    public function getSendingId(): string
    {
        return $this->sendingId;
    }

    protected function setSendingId(mixed $value): void
    {
        $this->sendingId = self::toStr($value);
    }

    /** Unique ID of the campaign the sending belongs to. */
    public function getCampaignId(): ?string
    {
        return $this->campaignId;
    }

    protected function setCampaignId(mixed $value): void
    {
        $this->campaignId = self::toNullableStr($value);
    }

    /** Number of messages of the sending (recipients, not SMS parts). */
    public function getNbMessages(): int
    {
        return $this->nbMessages;
    }

    protected function setNbMessages(mixed $value): void
    {
        $this->nbMessages = self::toInt($value);
    }

    /** Messages delivered to the recipient. */
    public function getNbDelivered(): int
    {
        return $this->nbDelivered;
    }

    protected function setNbDelivered(mixed $value): void
    {
        $this->nbDelivered = self::toInt($value);
    }

    /** Messages that will not be delivered. */
    public function getNbFailed(): int
    {
        return $this->nbFailed;
    }

    protected function setNbFailed(mixed $value): void
    {
        $this->nbFailed = self::toInt($value);
    }

    /** Messages still on their way, including those with no delivery receipt yet. */
    public function getNbPending(): int
    {
        return $this->nbPending;
    }

    protected function setNbPending(mixed $value): void
    {
        $this->nbPending = self::toInt($value);
    }

    /** Messages scheduled for a future date, not sent yet. */
    public function getNbScheduled(): int
    {
        return $this->nbScheduled;
    }

    protected function setNbScheduled(mixed $value): void
    {
        $this->nbScheduled = self::toInt($value);
    }

    /** Messages whose scheduling was cancelled. */
    public function getNbCancelled(): int
    {
        return $this->nbCancelled;
    }

    protected function setNbCancelled(mixed $value): void
    {
        $this->nbCancelled = self::toInt($value);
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

    /** Date and time of the first message sent, or null. */
    public function getFirstSentOn(): ?DateTime
    {
        return $this->firstSentOn;
    }

    protected function setFirstSentOn(mixed $value): void
    {
        $this->firstSentOn = self::toDateTime($value);
    }

    /** Date and time of the most recent status update, or null if none was received yet. */
    public function getLastStatusOn(): ?DateTime
    {
        return $this->lastStatusOn;
    }

    protected function setLastStatusOn(mixed $value): void
    {
        $this->lastStatusOn = self::toDateTime($value);
    }

}
