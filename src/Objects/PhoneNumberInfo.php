<?php

namespace Oxemis\OxiSms\Objects;

/**
 * Analysis of a phone number, as returned by GET /tools/msisdn
 * (https://api.oxisms.com/doc/#/tools/get_tools_msisdn).
 *
 * Only the format is checked: a valid number may not exist.
 */
class PhoneNumberInfo extends ApiObject
{

    private string $originalPhoneNumber = "";
    private ?string $MSISDN = null;
    private ?string $nationalNumber = null;
    private ?string $countryCode = null;
    private ?string $countryISO = null;
    private bool $isValid = false;
    private bool $isMobile = false;

    /** The phone number as you gave it (e.g. "06.01.02.03.04"). */
    public function getOriginalPhoneNumber(): string
    {
        return $this->originalPhoneNumber;
    }

    /** The API sends "PhoneNumber" (its documentation says "OriginalPhoneNumber"): both are read. */
    protected function setPhoneNumber(mixed $value): void
    {
        $this->originalPhoneNumber = self::toStr($value);
    }

    protected function setOriginalPhoneNumber(mixed $value): void
    {
        $this->originalPhoneNumber = self::toStr($value);
    }

    /** The number in international MSISDN format (e.g. "33601020304"). */
    public function getMSISDN(): ?string
    {
        return $this->MSISDN;
    }

    protected function setMSISDN(mixed $value): void
    {
        $this->MSISDN = self::toNullableStr($value);
    }

    /** The number in national format, to call it from within its country (e.g. "0601020304"). */
    public function getNationalNumber(): ?string
    {
        return $this->nationalNumber;
    }

    protected function setNationalNumber(mixed $value): void
    {
        $this->nationalNumber = self::toNullableStr($value);
    }

    /** International dialing code of the country of the number (e.g. "33"). */
    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    protected function setCountryCode(mixed $value): void
    {
        $this->countryCode = self::toNullableStr($value);
    }

    /** ISO code of the country of the number (e.g. "FR"). The API sends "CountryIso". */
    public function getCountryISO(): ?string
    {
        return $this->countryISO;
    }

    protected function setCountryISO(mixed $value): void
    {
        $this->countryISO = self::toNullableStr($value);
    }

    /** True if the format of the number is valid (its existence is not checked). */
    public function isValid(): bool
    {
        return $this->isValid;
    }

    protected function setIsValid(mixed $value): void
    {
        $this->isValid = self::toBool($value);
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

}
