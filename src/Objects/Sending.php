<?php

namespace Oxemis\OxiSms\Objects;

/**
 * Answer of POST /send (https://api.oxisms.com/doc/#/send/post_send) and of POST /cost
 * (https://api.oxisms.com/doc/#/send/post_cost).
 *
 * The recipients are split in three lists:
 * - OK       : valid recipients, who will receive the message;
 * - Filtered : recipients removed because they are in your unsubscribe or bounce list, or because
 *              their destination is not covered (see SendingRecipient::getFilteredReason());
 * - Invalid  : recipients whose phone number is not valid.
 *
 * getOK(), getFiltered() and getInvalid() return the raw JSON items (stdClass objects);
 * getOKRecipients(), getFilteredRecipients() and getInvalidRecipients() return SendingRecipient objects.
 */
class Sending extends ApiObject
{

    private string $sendingId = "";
    private float $totalCost = 0.0;

    /** @var list<mixed> */
    private array $filtered = [];

    /** @var list<mixed> */
    private array $invalid = [];

    /** @var list<mixed> */
    private array $OK = [];

    private ?float $credits = null;
    private ?bool $insufficientCredits = null;

    /**
     * Get the internal ID of the sending, to follow it with trackingAPI.
     * Empty string when nothing was sent: no valid recipient left, or answer of /cost.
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
     * Get the total cost of the sending, in credits.
     *
     * @return float
     */
    public function getTotalCost(): float
    {
        return $this->totalCost;
    }

    protected function setTotalCost(mixed $totalCost): void
    {
        $this->totalCost = self::toFloat($totalCost);
    }

    /**
     * Get the filtered recipients (raw JSON items, stdClass).
     *
     * @return list<mixed>
     */
    public function getFiltered(): array
    {
        return $this->filtered;
    }

    protected function setFiltered(mixed $filtered): void
    {
        $this->filtered = self::toRawList($filtered);
    }

    /**
     * Get the invalid recipients (raw JSON items, stdClass).
     *
     * @return list<mixed>
     */
    public function getInvalid(): array
    {
        return $this->invalid;
    }

    protected function setInvalid(mixed $invalid): void
    {
        $this->invalid = self::toRawList($invalid);
    }

    /**
     * Get the valid recipients (raw JSON items, stdClass). Empty when no valid recipient is left.
     *
     * @return list<mixed>
     */
    public function getOK(): array
    {
        return $this->OK;
    }

    protected function setOK(mixed $ok): void
    {
        $this->OK = self::toRawList($ok);
    }

    /**
     * Valid recipients, who will receive the message (with their Token, Encoding, Cost and TextMessage).
     *
     * @return list<SendingRecipient>
     */
    public function getOKRecipients(): array
    {
        return SendingRecipient::mapList($this->OK);
    }

    /**
     * Recipients removed from the sending (see SendingRecipient::getFilteredReason()).
     *
     * @return list<SendingRecipient>
     */
    public function getFilteredRecipients(): array
    {
        return SendingRecipient::mapList($this->filtered);
    }

    /**
     * Recipients whose phone number is not valid.
     *
     * @return list<SendingRecipient>
     */
    public function getInvalidRecipients(): array
    {
        return SendingRecipient::mapList($this->invalid);
    }

    /**
     * Your remaining credits (answer of /cost only, null otherwise).
     *
     * @return float|null
     */
    public function getCredits(): ?float
    {
        return $this->credits;
    }

    protected function setCredits(mixed $credits): void
    {
        $this->credits = self::toNullableFloat($credits);
    }

    /**
     * True if the cost exceeds your remaining credits: /send would refuse this sending
     * (answer of /cost only, null otherwise).
     *
     * @return bool|null
     */
    public function isInsufficientCredits(): ?bool
    {
        return $this->insufficientCredits;
    }

    protected function setInsufficientCredits(mixed $insufficientCredits): void
    {
        $this->insufficientCredits = self::toNullableBool($insufficientCredits);
    }

}
