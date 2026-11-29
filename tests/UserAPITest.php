<?php

namespace Oxemis\OxiSms\Tests;

use DateTime;
use DateTimeZone;
use Oxemis\OxiSms\Objects\User;

class UserAPITest extends ApiTestCase
{

    public function testGetUser(): void
    {
        $client = $this->client([self::json([
            "CompanyName" => "ACME",
            "Credits" => 1520,
            "CreditsValidBefore" => "2026-12-31",
            "Rates" => [["CountryCode" => 33, "Country" => "France", "Cost" => 1], ["CountryCode" => "32", "Country" => "Belgium", "Cost" => 1.7]],
            "SomethingNew" => true,
        ])]);
        $user = $client->userAPI->getUser();
        $this->assertRoute("GET", "/user");
        self::assertInstanceOf(User::class, $user);
        self::assertSame("ACME", $user->getCompanyName());
        self::assertSame(1520, $user->getCredits());
        self::assertSame(1520.0, $user->getCreditsAmount());
        self::assertSame(["Country" => "Belgium", "CountryCode" => "32", "Cost" => 1.7], $user->getRates()[1]);
        self::assertSame(1.7, $user->getRateForCountryCode(32));
        self::assertNull($user->getRateForCountryCode("1"));
    }

    public function testCreditsValidBeforeIsTheLastDayIncludedInParisTime(): void
    {
        $client = $this->client([self::json(["CompanyName" => "ACME", "Credits" => 10, "CreditsValidBefore" => "2026-12-31", "Rates" => []])]);
        $user = $client->userAPI->getUser();
        $date = $user->getCreditsValidBefore();
        self::assertNotNull($date);
        self::assertSame("2026-12-31 00:00:00 Europe/Paris", $date->format("Y-m-d H:i:s e"));
        $paris = new DateTimeZone("Europe/Paris");
        self::assertTrue($user->isCreditsValidOn(new DateTime("2026-12-31 23:30:00", $paris)));
        self::assertFalse($user->isCreditsValidOn(new DateTime("2027-01-01 00:10:00", $paris)));
    }

    public function testNullAndUnusualValuesDoNotFail(): void
    {
        // CreditsValidBefore null used to throw a TypeError, a decimal credit as a string too
        $client = $this->client([self::json(["CompanyName" => null, "Credits" => "12,5", "CreditsValidBefore" => null, "Rates" => null])]);
        $user = $client->userAPI->getUser();
        self::assertSame("", $user->getCompanyName());
        self::assertSame(12, $user->getCredits());
        self::assertSame(12.5, $user->getCreditsAmount());
        self::assertNull($user->getCreditsValidBefore());
        self::assertTrue($user->isCreditsValidOn());
        self::assertSame([], $user->getRates());
    }

    public function testFieldNamesAreReadWithoutCase(): void
    {
        $client = $this->client([self::json(["companyname" => "ACME", "CREDITS" => 3])]);
        $user = $client->userAPI->getUser();
        self::assertSame("ACME", $user->getCompanyName());
        self::assertSame(3, $user->getCredits());
    }

}
