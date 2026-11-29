<?php

namespace Oxemis\OxiSms\Tests;

use GuzzleHttp\Psr7\Response;
use Oxemis\OxiSms\Objects\ExclusionEntry;

class ExclusionListsTest extends ApiTestCase
{

    public function testUnsubscribeListIsReadFromTheBareArray(): void
    {
        // The API sends a bare array (1.0 read "->data" and always returned an empty list)
        $client = $this->client([self::json([["Id" => 7, "PhoneNumber" => "33600000001"], ["Id" => 9, "PhoneNumber" => "33600000002"]]), self::noContent()]);
        self::assertSame([7 => "33600000001", 9 => "33600000002"], $client->blacklistsAPI->getBlacklistedPhoneNumbers(5));
        $this->assertRoute("GET", "/blacklist");
        self::assertSame(["lastid" => "5"], $this->query());
        self::assertNull($client->blacklistsAPI->getBlacklistedPhoneNumbers());
    }

    public function testUnsubscribeListWithDetails(): void
    {
        $client = $this->client([self::json([
            ["Id" => 7, "PhoneNumber" => "33600000001", "DateAdded" => "2026-11-16T10:00:00+01:00", "Source" => "sms"],
            ["Id" => 9, "PhoneNumber" => "33600000002", "DateAdded" => null, "Source" => null],
        ], 200, ["x-oxisms-details" => "0"])]);
        $list = $client->blacklistsAPI->getBlacklistEntries();
        self::assertSame(["lastid" => "-1", "details" => "1"], $this->query());
        self::assertCount(2, $list);
        self::assertFalse($list->isDetailsComplete());
        self::assertSame(9, $list->getLastId());
        $first = $list->getEntries()[0];
        self::assertSame(ExclusionEntry::SOURCE_SMS, $first->getSource());
        self::assertSame("2026-11-16T10:00:00+01:00", $first->getDateAdded()?->format(DATE_RFC3339));
        self::assertNull($list->getEntries()[1]->getDateAdded());
    }

    public function testEntriesWithoutDetailsAndEmptyList(): void
    {
        $client = $this->client([self::json([["Id" => 1, "PhoneNumber" => "33600000001"]]), self::noContent()]);
        $list = $client->bouncesAPI->getBouncelistEntries(-1, false);
        self::assertSame(["lastid" => "-1"], $this->query());
        self::assertNull($list->isDetailsComplete());
        $empty = $client->bouncesAPI->getBouncelistEntries();
        self::assertCount(0, $empty);
        self::assertTrue($empty->isDetailsComplete());
        self::assertNull($empty->getLastId());
    }

    public function testAddSendsTheNumbersInTheJsonBody(): void
    {
        // 1.0 sent "phonenumbers " (trailing space) in the URL: the API never saw the numbers
        $client = $this->client([self::json(["OK" => ["33600000001", "33600000002"], "ERRORS" => []])]);
        self::assertTrue($client->blacklistsAPI->addPhoneNumberToBlacklist("+33600000001; +33600000002"));
        $this->assertRoute("POST", "/blacklist");
        self::assertSame("", $this->request()->getUri()->getQuery());
        self::assertSame("application/json", $this->request()->getHeaderLine("Content-Type"));
        self::assertSame(["PhoneNumbers" => ["+33600000001", "+33600000002"]], $this->body());
    }

    public function testBoolIsFalseWhenANumberIsRefused(): void
    {
        $client = $this->client([self::json(["OK" => ["33600000001"], "ERRORS" => ["12"]])]);
        $result = $client->blacklistsAPI->addToBlacklist(["+33600000001", "12"]);
        self::assertFalse($result->isSuccess());
        self::assertSame(["33600000001"], $result->getOK());
        self::assertSame(["12"], $result->getErrors());
    }

    public function testRemoveFromUnsubscribeList(): void
    {
        $client = $this->client([self::json(["OK" => ["33600000001"], "ERRORS" => []]), self::json(["OK" => ["33600000001"], "ERRORS" => []])]);
        self::assertTrue($client->blacklistsAPI->deletePhoneNumberInBlacklist("+33600000001"));
        $this->assertRoute("DELETE", "/blacklist");
        self::assertSame(["PhoneNumbers" => ["+33600000001"]], $this->body());
        self::assertTrue($client->blacklistsAPI->removeFromBlacklist(["+33600000001"])->isSuccess());
    }

    public function testInvalidListIsRefusedWithoutRequest(): void
    {
        $client = $this->client([]);
        $e = self::catchException(fn() => $client->blacklistsAPI->addPhoneNumberToBlacklist(" ; "));
        self::assertSame(400, $e->getCode());
        self::assertCount(0, $this->history);
    }

    public function testBounceList(): void
    {
        $client = $this->client([
            self::json([["Id" => 3, "PhoneNumber" => "33600000009", "DateAdded" => "2026-11-01T08:00:00+01:00", "Source" => "detected"]], 200, ["x-oxisms-details" => "1"]),
            self::json([["Id" => 3, "PhoneNumber" => "33600000009"]]),
            self::json(["OK" => ["33600000009"], "ERRORS" => []]),
            self::json(["OK" => ["33600000009"], "ERRORS" => []]),
            self::json(["OK" => ["33600000009"], "ERRORS" => []]),
        ]);
        $list = $client->bouncesAPI->getBouncelistEntries();
        $this->assertRoute("GET", "/bouncelist");
        self::assertTrue($list->isDetailsComplete());
        self::assertSame(ExclusionEntry::SOURCE_DETECTED, $list->getEntries()[0]->getSource());
        self::assertSame([3 => "33600000009"], $client->bouncesAPI->getBouncedPhoneNumbers());
        self::assertTrue($client->bouncesAPI->addPhoneNumberToBouncelist("+33600000009"));
        $this->assertRoute("POST", "/bouncelist");
        self::assertSame(["PhoneNumbers" => ["+33600000009"]], $this->body());
        self::assertTrue($client->bouncesAPI->deletePhoneNumberInBouncelist("+33600000009"));
        $this->assertRoute("DELETE", "/bouncelist");
        // Deprecated alias, kept for compatibility
        self::assertTrue($client->bouncesAPI->deleteEmailInBouncelist("+33600000009"));
        $this->assertRoute("DELETE", "/bouncelist");
    }

    public function testAnswerWithoutContentMeansSuccess(): void
    {
        $client = $this->client([new Response(204)]);
        self::assertTrue($client->bouncesAPI->removeFromBouncelist("+33600000009")->isSuccess());
    }

}
