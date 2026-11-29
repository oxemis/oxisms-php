<?php

namespace Oxemis\OxiSms\Objects;

/**
 * One recipient in the answer of /send or /cost (lists "OK", "Filtered" and "Invalid").
 */
class SendingRecipient extends ApiObject
{

    /** Filtered because the number is in your unsubscribe list. */
    public const FILTERED_UNSUBSCRIBED = "Blacklist";

    /** Filtered because the number is in your bounce list (invalid number). */
    public const FILTERED_BOUNCED = "Bouncelist";

    /** Filtered because the destination country is not covered. */
    public const FILTERED_NOT_COVERED = "Destination not covered";

    private string $phoneNumber = "";
    private ?string $MSISDN = null;
    private bool $isValidFormat = false;
    private bool $isMobile = false;
    private ?string $countryCode = null;
    private ?string $countryISO = null;

    /** @var array<mixed>|null */
    private ?array $metaData = null;
    private ?string $token = null;
    private ?string $encoding = null;
    private ?float $cost = null;
    private ?string $textMessage = null;
    private ?string $filteredReason = null;

    /** Phone number as you gave it. */
    public function getPhoneNumber(): string
    {
        return $this->phoneNumber;
    }

    protected function setPhoneNumber(mixed $value): void
    {
        $this->phoneNumber = self::toStr($value);
    }

    /** Phone number in international MSISDN format (e.g. "33601020304"). */
    public function getMSISDN(): ?string
    {
        return $this->MSISDN;
    }

    protected function setMSISDN(mixed $value): void
    {
        $this->MSISDN = self::toNullableStr($value);
    }

    /** True if the format of the number is valid. */
    public function isValidFormat(): bool
    {
        return $this->isValidFormat;
    }

    protected function setIsValidFormat(mixed $value): void
    {
        $this->isValidFormat = self::toBool($value);
    }

    /** True if the number is a mobile phone. */
    public function isMobile(): bool
    {
        return $this->isMobile;
    }

    protected function setIsMobile(mixed $value): void
    {
        $this->isMobile = self::toBool($value);
    }

    /** International dialing code (e.g. "33"). */
    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    protected function setCountryCode(mixed $value): void
    {
        $this->countryCode = self::toNullableStr($value);
    }

    /** ISO code of the country (e.g. "FR"). */
    public function getCountryISO(): ?string
    {
        return $this->countryISO;
    }

    protected function setCountryISO(mixed $value): void
    {
        $this->countryISO = self::toNullableStr($value);
    }

    /**
     * Meta data you gave for this recipient (merge fields), or null.
     *
     * @return array<mixed>|null
     */
    public function getMetaData(): ?array
    {
        return $this->metaData;
    }

    protected function setMetaData(mixed $value): void
    {
        $this->metaData = self::toAssocArray($value);
    }

    /** Unique identifier of the message (only in the "OK" list of /send), to follow it with trackingAPI. */
    public function getToken(): ?string
    {
        return $this->token;
    }

    protected function setToken(mixed $value): void
    {
        $this->token = self::toNullableStr($value);
    }

    /** Encoding selected for this recipient: "gsm" or "unicode" (only in the "OK" list). */
    public function getEncoding(): ?string
    {
        return $this->encoding;
    }

    protected function setEncoding(mixed $value): void
    {
        $this->encoding = self::toNullableStr($value);
    }

    /** Cost, in credits, of the message for this recipient (only in the "OK" list). */
    public function getCost(): ?float
    {
        return $this->cost;
    }

    protected function setCost(mixed $value): void
    {
        $this->cost = self::toNullableFloat($value);
    }

    /** Text that will be sent to this recipient, merge fields replaced (only in the "OK" list). */
    public function getTextMessage(): ?string
    {
        return $this->textMessage;
    }

    protected function setTextMessage(mixed $value): void
    {
        $this->textMessage = self::toNullableStr($value);
    }

    /**
     * Why the recipient was filtered (only in the "Filtered" list): one of the FILTERED_* constants.
     */
    public function getFilteredReason(): ?string
    {
        return $this->filteredReason;
    }

    protected function setFilteredReason(mixed $value): void
    {
        $this->filteredReason = self::toNullableStr($value);
    }

}
