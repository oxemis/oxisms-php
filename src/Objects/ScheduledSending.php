<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;

/**
 * A sending scheduled for later, as returned by GET /scheduled
 * (https://api.oxisms.com/doc/#/send/get_scheduled).
 */
class ScheduledSending extends ApiObject
{

    private string $sendingId = "";
    private ?DateTime $scheduledDateTime = null;
    private int $nbSMS = 0;
    private float $cost = 0.0;
    private string $message = "";
    private string $campaign = "";

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get the internal ID of the sending (to cancel it with SendAPI::deleteScheduled()).
     *
     * @return string
     */
    public function getSendingId(): string
    {
        return $this->sendingId;
    }

    protected function setSendingId(mixed $sendingId): void
    {
        $this->sendingId = self::toStr($sendingId);
    }

    /**
     * Get the scheduled date and time (null if the API did not give it).
     *
     * @return DateTime|null
     */
    public function getScheduledDateTime(): ?DateTime
    {
        return $this->scheduledDateTime;
    }

    protected function setScheduledDateTime(mixed $scheduledDateTime): void
    {
        $this->scheduledDateTime = self::toDateTime($scheduledDateTime);
    }

    /**
     * Get the number of messages (recipients).
     *
     * @return int
     */
    public function getNbSMS(): int
    {
        return $this->nbSMS;
    }

    protected function setNbSMS(mixed $nbSMS): void
    {
        $this->nbSMS = self::toInt($nbSMS);
    }

    /**
     * Get the total cost of the sending, in credits (given back if you cancel it).
     *
     * @return float
     */
    public function getCost(): float
    {
        return $this->cost;
    }

    protected function setCost(mixed $cost): void
    {
        $this->cost = self::toFloat($cost);
    }

    /**
     * Get the message that will be sent (for a customized message, one of the messages).
     *
     * @return string
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    protected function setMessage(mixed $message): void
    {
        $this->message = self::toStr($message);
    }

    /**
     * Get the name of the campaign associated with the sending (empty if none was given).
     *
     * @return string
     */
    public function getCampaign(): string
    {
        return $this->campaign;
    }

    protected function setCampaign(mixed $campaign): void
    {
        $this->campaign = self::toStr($campaign);
    }

}
