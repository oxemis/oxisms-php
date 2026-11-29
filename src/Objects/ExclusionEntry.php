<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;

/**
 * A phone number of your unsubscribe list (GET /blacklist) or of your bounce list (GET /bouncelist).
 */
class ExclusionEntry extends ApiObject
{

    /** Unsubscribe list: the recipient answered STOP (or used the unsubscribe link) after one of your messages. */
    public const SOURCE_SMS = "sms";

    /** Bounce list: detected automatically after failed deliveries. */
    public const SOURCE_DETECTED = "detected";

    /** Both lists: added manually (in the application or with the API). */
    public const SOURCE_MANUAL = "manual";

    private int $id = 0;
    private string $phoneNumber = "";
    private ?DateTime $dateAdded = null;
    private ?string $source = null;

    /**
     * Internal ID of the entry: give the highest one you know as $lastId to get only the newer entries.
     */
    public function getId(): int
    {
        return $this->id;
    }

    protected function setId(mixed $value): void
    {
        $this->id = self::toInt($value);
    }

    /**
     * Phone number, in international MSISDN format (e.g. "33601020304").
     */
    public function getPhoneNumber(): string
    {
        return $this->phoneNumber;
    }

    protected function setPhoneNumber(mixed $value): void
    {
        $this->phoneNumber = self::toStr($value);
    }

    /**
     * When the number was added (only with details, null if not known yet).
     */
    public function getDateAdded(): ?DateTime
    {
        return $this->dateAdded;
    }

    protected function setDateAdded(mixed $value): void
    {
        $this->dateAdded = self::toDateTime($value);
    }

    /**
     * How the number got there (only with details, null if not known yet): one of the SOURCE_* constants.
     */
    public function getSource(): ?string
    {
        return $this->source;
    }

    protected function setSource(mixed $value): void
    {
        $this->source = self::toNullableStr($value);
    }

}
