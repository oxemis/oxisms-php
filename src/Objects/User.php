<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;
use DateTimeInterface;
use DateTimeZone;

/**
 * Your OxiSMS account, as returned by GET /user (https://api.oxisms.com/doc/#/user).
 */
class User extends ApiObject
{

    private string $companyName = "";
    private float $credits = 0.0;
    private ?DateTime $creditsValidBefore = null;

    /** @var list<array{Country: string|null, CountryCode: mixed, Cost: float|null}> */
    private array $rates = [];

    /**
     * Name of the company or the organization.
     *
     * @return string
     */
    public function getCompanyName(): string
    {
        return $this->companyName;
    }

    protected function setCompanyName(mixed $companyName): void
    {
        $this->companyName = self::toStr($companyName);
    }

    /**
     * Number of remaining credits, as an integer (decimals are dropped: use getCreditsAmount()
     * for the exact balance).
     *
     * @return int
     */
    public function getCredits(): int
    {
        return (int)$this->credits;
    }

    /**
     * Exact number of remaining credits (may have decimals: some destinations cost 1.5 credits).
     *
     * @return float
     */
    public function getCreditsAmount(): float
    {
        return $this->credits;
    }

    protected function setCredits(mixed $credits): void
    {
        $this->credits = self::toFloat($credits);
    }

    /**
     * Last day of validity of your credits, INCLUDED (this day at 0:00, Paris time), or null if
     * your credits do not expire.
     *
     * Your credits can still be used during that whole day. To check whether they are still valid,
     * use isCreditsValidOn() rather than comparing this date with the current time.
     *
     * @return DateTime|null
     */
    public function getCreditsValidBefore(): ?DateTime
    {
        return $this->creditsValidBefore;
    }

    protected function setCreditsValidBefore(mixed $creditsValidBefore): void
    {
        $this->creditsValidBefore = self::toParisDay($creditsValidBefore);
    }

    /**
     * True if the credits can be used on the given day (today by default), the last day of
     * validity included. Days are compared in Paris time.
     *
     * @param DateTimeInterface|null $date
     * @return bool
     */
    public function isCreditsValidOn(?DateTimeInterface $date = null): bool
    {
        if (is_null($this->creditsValidBefore)) {
            return true;
        }
        $paris = new DateTimeZone(self::API_TIMEZONE);
        $day = DateTime::createFromInterface($date ?? new DateTime())->setTimezone($paris)->format("Y-m-d");
        return $day <= $this->creditsValidBefore->format("Y-m-d");
    }

    /**
     * List of rates. Each item has 3 keys:
     * - "Country"     => name of the destination (e.g. "Belgium");
     * - "CountryCode" => international dialing code (e.g. 32);
     * - "Cost"        => cost (in credits) of each SMS sent to this destination (e.g. 1.7).
     *
     * @return list<array{Country: string|null, CountryCode: mixed, Cost: float|null}>
     */
    public function getRates(): array
    {
        return $this->rates;
    }

    /**
     * @param mixed $rates
     */
    protected function setRates(mixed $rates): void
    {
        $list = [];
        if (is_array($rates)) {
            foreach ($rates as $rate) {
                $rate = self::toAssocArray($rate);
                if (is_null($rate)) {
                    continue;
                }
                $rate = array_change_key_case($rate, CASE_LOWER);
                $list[] = [
                    "Country" => self::toNullableStr($rate["country"] ?? null),
                    "CountryCode" => $rate["countrycode"] ?? null,
                    "Cost" => self::toNullableFloat($rate["cost"] ?? null),
                ];
            }
        }
        $this->rates = $list;
    }

    /**
     * Cost (in credits) of one SMS sent to this international dialing code (e.g. 33 or "33"),
     * or null if the destination is not covered.
     *
     * @param int|string $countryCode
     * @return float|null
     */
    public function getRateForCountryCode(int|string $countryCode): ?float
    {
        foreach ($this->rates as $rate) {
            if (is_scalar($rate["CountryCode"]) && ltrim((string)$rate["CountryCode"], "+") === ltrim((string)$countryCode, "+")) {
                return $rate["Cost"];
            }
        }
        return null;
    }

}
