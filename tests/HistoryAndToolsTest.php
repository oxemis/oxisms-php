<?php

namespace Oxemis\OxiSms\Tests;

use DateTime;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Oxemis\OxiSms\Components\HistoryAPI;
use Oxemis\OxiSms\Objects\HistoryEntry;

class HistoryAndToolsTest extends ApiTestCase
{

    /**
     * @return array<string, mixed>
     */
    private static function entry(string $id): array
    {
        return ["SendingId" => $id, "SentOn" => "2026-11-20T10:00:00+01:00", "ScheduledDate" => null, "Sender" => "ACME", "TotalRecipients" => 10, "TotalCost" => 10.5, "Campaign" => "Promo", "SampleMessage" => "Hi", "Type" => "API", "Source" => "API", "API" => true];
    }

    public function testHistory(): void
    {
        $client = $this->client([self::json(["query" => ["x-startdate" => "2026-11-13T10:00:00+01:00", "x-enddate" => "2026-11-20T10:00:00+01:00"], "data" => [self::entry("s1"), self::entry("s2")]])]);
        $result = $client->historyAPI->getHistory(new DateTime("2026-11-13T10:00:00+01:00"), null, HistoryAPI::TYPE_API, HistoryAPI::SOURCE_API);
        $this->assertRoute("GET", "/history");
        self::assertSame(["start" => "2026-11-13T10:00:00+01:00", "type" => "api", "source" => "api"], $this->query());
        self::assertCount(2, $result);
        self::assertSame("2026-11-20T10:00:00+01:00", $result->getEndDate()?->format(DATE_RFC3339));
        $first = $result->getEntries()[0];
        self::assertSame(HistoryEntry::TYPE_API, $first->getType());
        self::assertSame(HistoryEntry::SOURCE_API, $first->getSource());
        self::assertTrue($first->isAPI());
        self::assertSame(10, $first->getTotalRecipients());
        self::assertSame("ACME", $first->getSender());
    }

    public function testHistoryOfOneSendingIsASingleObject(): void
    {
        // With sendingid, "data" is an object, not a list
        $client = $this->client([self::json(["query" => [], "data" => self::entry("s1")]), self::noContent()]);
        self::assertSame("s1", $client->historyAPI->getSending("s1")?->getSendingId());
        self::assertSame(["sendingid" => "s1"], $this->query());
        self::assertNull($client->historyAPI->getSending("s2"));
    }

    public function testEmptyHistory(): void
    {
        $client = $this->client([self::json(["query" => [], "data" => []]), self::noContent()]);
        self::assertCount(0, $client->historyAPI->getHistory());
        self::assertCount(0, $client->historyAPI->getHistory());
    }

    public function testInvalidFilterIsRefused(): void
    {
        $client = $this->client([]);
        $this->expectException(InvalidArgumentException::class);
        $client->historyAPI->getHistory(null, null, "sms");
    }

    public function testHealthIsPlainText(): void
    {
        $client = $this->client([new Response(200, ["Content-Type" => "text/html"], "OK"), new Response(200, [], "KO")]);
        self::assertTrue($client->toolsAPI->isApiHealthy());
        $this->assertRoute("GET", "/health");
        self::assertFalse($client->toolsAPI->isApiHealthy());
    }

    public function testPhoneNumbersInfoFollowsTheRealFieldNames(): void
    {
        // The API sends "PhoneNumber" and "CountryIso" (documented as OriginalPhoneNumber and CountryISO)
        $client = $this->client([self::json([
            ["PhoneNumber" => "06.01.02.03.04", "MSISDN" => "33601020304", "NationalNumber" => "0601020304", "CountryCode" => 33, "CountryIso" => "FR", "IsValid" => true, "IsMobile" => true],
            ["PhoneNumber" => "12", "MSISDN" => "", "NationalNumber" => "", "CountryCode" => null, "CountryIso" => null, "IsValid" => false, "IsMobile" => false],
        ])]);
        $list = $client->toolsAPI->getPhoneNumbersInfo(["06.01.02.03.04", "12"], "BE");
        $this->assertRoute("GET", "/tools/msisdn");
        self::assertSame(["phonenumbers" => "06.01.02.03.04;12", "countrycode" => "BE"], $this->query());
        self::assertSame("06.01.02.03.04", $list[0]->getOriginalPhoneNumber());
        self::assertSame("33601020304", $list[0]->getMSISDN());
        self::assertSame("0601020304", $list[0]->getNationalNumber());
        self::assertSame("33", $list[0]->getCountryCode());
        self::assertSame("FR", $list[0]->getCountryISO());
        self::assertTrue($list[0]->isValid());
        self::assertTrue($list[0]->isMobile());
        self::assertFalse($list[1]->isValid());
        self::assertNull($list[1]->getCountryISO());
    }

    public function testOnePhoneNumberInfo(): void
    {
        $client = $this->client([self::json([["OriginalPhoneNumber" => "0601020304", "MSISDN" => "33601020304", "CountryISO" => "FR", "IsValid" => true]])]);
        $info = $client->toolsAPI->getPhoneNumberInfo("0601020304");
        self::assertSame(["phonenumbers" => "0601020304", "countrycode" => "FR"], $this->query());
        self::assertNotNull($info);
        self::assertSame("0601020304", $info->getOriginalPhoneNumber());
        self::assertSame("FR", $info->getCountryISO());
        self::assertSame([], $client->toolsAPI->getPhoneNumbersInfo([]));
    }

    public function testShortenUrlIsAnObject(): void
    {
        $answer = ["OriginalUrl" => "https://example.com/a/very/long/url", "ShortenedUrl" => "https://ssms.fr/l/2j5u6n", "ShortenedUrlSMS" => "ssms.fr/l/2j5u6n"];
        $client = $this->client([self::json($answer), self::json([$answer])]);
        $url = $client->toolsAPI->shortenUrl("https://example.com/a/very/long/url");
        $this->assertRoute("GET", "/shortenurl");
        self::assertSame(["url" => "https://example.com/a/very/long/url"], $this->query());
        self::assertSame("https://ssms.fr/l/2j5u6n", $url->getShortenedUrl());
        self::assertSame("ssms.fr/l/2j5u6n", $url->getShortenedUrlSMS());
        self::assertSame("https://example.com/a/very/long/url", $url->getOriginalUrl());
        // As documented (a list): also read
        self::assertSame("ssms.fr/l/2j5u6n", $client->toolsAPI->shortenUrl("https://example.com/a/very/long/url")->getShortenedUrlSMS());
    }

}
