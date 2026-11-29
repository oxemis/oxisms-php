<?php

namespace Oxemis\OxiSms\Tests;

use DateTime;
use DateTimeImmutable;
use Oxemis\OxiSms\Objects\Message;
use Oxemis\OxiSms\Objects\Recipient;
use Oxemis\OxiSms\Objects\SendingRecipient;

class SendAPITest extends ApiTestCase
{

    /**
     * @return array<string, mixed>
     */
    private static function sendAnswer(): array
    {
        return [
            "SendingId" => "abc123",
            "TotalCost" => 2,
            "Filtered" => [["PhoneNumber" => "+33600000003", "MSISDN" => "33600000003", "IsValidFormat" => true, "IsMobile" => true, "CountryCode" => "33", "CountryISO" => "FR", "FilteredReason" => "Blacklist"]],
            "Invalid" => [["PhoneNumber" => "12", "MSISDN" => "12", "IsValidFormat" => false, "IsMobile" => false, "CountryCode" => null, "CountryISO" => null]],
            "OK" => [
                ["PhoneNumber" => "+33600000001", "MSISDN" => "33600000001", "IsValidFormat" => true, "IsMobile" => true, "CountryCode" => "33", "CountryISO" => "FR", "Encoding" => "gsm", "Cost" => 1, "TextMessage" => "Hi Joe", "MetaData" => ["Name" => "Joe"], "Token" => "tok1"],
                ["PhoneNumber" => "+33600000002", "MSISDN" => "33600000002", "IsValidFormat" => true, "IsMobile" => true, "CountryCode" => "33", "CountryISO" => "FR", "Encoding" => "gsm", "Cost" => 1, "TextMessage" => "Hi", "Token" => "tok2"],
            ],
        ];
    }

    public function testSendPostsTheMessageAsJson(): void
    {
        $client = $this->client([self::json(self::sendAnswer())]);
        $m = (new Message())
            ->setMessage("Hi {{Name}}")
            ->setCampaignName("Test")
            ->setStrategy(Message::STRATEGY_NOTIFICATION)
            ->addRecipient(new Recipient("+33600000001", ["Name" => "Joe"]))
            ->addRecipientPhoneNumber("+33600000002");
        $sending = $client->sendAPI->send($m);

        $this->assertRoute("POST", "/send");
        self::assertSame("application/json", $this->request()->getHeaderLine("Content-Type"));
        $body = $this->body();
        self::assertSame(["Sender" => null, "Text" => "Hi {{Name}}"], $body["Message"]);
        self::assertSame(["CampaignName" => "Test", "Encoding" => "auto", "Strategy" => "notification", "Vocalization" => false, "AllowDuplicates" => false], $body["Options"]);

        self::assertSame("abc123", $sending->getSendingId());
        self::assertSame(2.0, $sending->getTotalCost());
        self::assertCount(2, $sending->getOK());
        $ok = $sending->getOKRecipients();
        self::assertSame("tok1", $ok[0]->getToken());
        self::assertSame("Hi Joe", $ok[0]->getTextMessage());
        self::assertSame(["Name" => "Joe"], $ok[0]->getMetaData());
        self::assertSame("FR", $ok[0]->getCountryISO());
        self::assertSame(SendingRecipient::FILTERED_UNSUBSCRIBED, $sending->getFilteredRecipients()[0]->getFilteredReason());
        self::assertFalse($sending->getInvalidRecipients()[0]->isValidFormat());
        self::assertNull($sending->getCredits());
    }

    public function testMetaDataIsNotGivenToTheNextRecipient(): void
    {
        $m = (new Message())->setMessage("Hi")
            ->addRecipient(new Recipient("+33600000001", ["Name" => "Joe"]))
            ->addRecipientPhoneNumber("+33600000002");
        $json = $m->jsonSerialize();
        self::assertSame([["PhoneNumber" => "+33600000001", "MetaData" => ["Name" => "Joe"]], ["PhoneNumber" => "+33600000002"]], $json["Recipients"]);
    }

    public function testCodeWrittenFor10StillWorks(): void
    {
        // Sample of the 1.0 README, unchanged
        $client = $this->client([self::json(self::sendAnswer())]);
        $myFirstRecipient = new Recipient();
        $myFirstRecipient->setPhoneNumber("+33600000001");
        $myFirstRecipient->setMetaData(["Name" => "Joe", "ID" => 1]);
        $m = new Message();
        $m->addRecipient($myFirstRecipient)
            ->setSender("OxiSMS")
            ->setEncoding("AUTO")
            ->setMessage("Hi {{Name}} ! This is your ID : {{ID}}");
        $m->setScheduledDateTime(new DateTime("2026-12-01 10:00:00"));
        $sending = $client->sendAPI->send($m);
        self::assertSame("abc123", $sending->getSendingId());
        self::assertIsObject($sending->getOK()[0]);
        $body = $this->body();
        self::assertIsArray($body["Message"]);
        self::assertSame("OxiSMS", $body["Message"]["Sender"]);
        self::assertSame([["PhoneNumber" => "+33600000001", "MetaData" => ["Name" => "Joe", "ID" => 1]]], $body["Recipients"]);
    }

    public function testAllowReplyScheduledDateAndMaxCredits(): void
    {
        $m = (new Message())->setMessage("Reply YES")->setAllowReply(true)->addRecipientPhoneNumber("+33600000001")
            ->setScheduledDateTime(new DateTimeImmutable("2026-12-01T10:00:00+01:00"))
            ->setMaxCreditsPerSending(5);
        $json = $m->jsonSerialize();
        self::assertIsArray($json["Message"]);
        self::assertTrue($json["Message"]["AllowReply"]);
        self::assertIsArray($json["Options"]);
        self::assertSame("2026-12-01T10:00:00+01:00", $json["Options"]["ScheduledDateTime"]);
        self::assertSame(5, $json["Options"]["MaxCreditsPerSending"]);
        self::assertInstanceOf(DateTime::class, $m->getScheduledDateTime());
        // Without reply mode, the key is not sent (same payload as before)
        $json = (new Message())->setMessage("x")->jsonSerialize();
        self::assertIsArray($json["Message"]);
        self::assertArrayNotHasKey("AllowReply", $json["Message"]);
    }

    public function testMessageWithoutTextDoesNotFail(): void
    {
        self::assertSame("", (new Message())->getMessage());
        self::assertSame("", (new Recipient())->getPhoneNumber());
    }

    public function testSendWithNoValidRecipientLeft(): void
    {
        // SendingId and OK are null: used to throw a TypeError
        $client = $this->client([self::json(["SendingId" => null, "TotalCost" => 0, "Filtered" => [], "Invalid" => [["PhoneNumber" => "12"]], "OK" => null])]);
        $sending = $client->sendAPI->send((new Message())->setMessage("Hi")->addRecipientPhoneNumber("12"));
        self::assertSame("", $sending->getSendingId());
        self::assertSame([], $sending->getOK());
        self::assertSame([], $sending->getOKRecipients());
        self::assertCount(1, $sending->getInvalid());
    }

    public function testCost(): void
    {
        $client = $this->client([self::json(["Credits" => 1, "Filtered" => [], "InsufficientCredits" => true, "Invalid" => [], "OK" => [["PhoneNumber" => "+33600000001", "Cost" => 2]], "TotalCost" => 2])]);
        $m = (new Message())->setMessage("Hi")->addRecipientPhoneNumber("+33600000001")->setMaxCreditsPerSending(1);
        $cost = $client->sendAPI->getCostOfMessage($m);
        $this->assertRoute("POST", "/cost");
        self::assertIsArray($this->body()["Options"]);
        self::assertArrayNotHasKey("MaxCreditsPerSending", $this->body()["Options"]);
        self::assertSame(1, $m->getMaxCreditsPerSending());
        self::assertSame("", $cost->getSendingId());
        self::assertSame(2.0, $cost->getTotalCost());
        self::assertSame(1.0, $cost->getCredits());
        self::assertTrue($cost->isInsufficientCredits());
        self::assertSame(2.0, $cost->getOKRecipients()[0]->getCost());
    }

    public function testGetScheduled(): void
    {
        $client = $this->client([
            self::json([
                ["SendingId" => "s1", "ScheduledDateTime" => "2026-12-01T10:00:00+01:00", "NbSMS" => 3, "Cost" => "4.5", "Message" => null, "Campaign" => "Promo"],
                ["SendingId" => "s2", "ScheduledDateTime" => null],
            ]),
            self::noContent(),
        ]);
        $list = $client->sendAPI->getScheduled();
        $this->assertRoute("GET", "/scheduled");
        self::assertNotNull($list);
        self::assertSame("s1", $list[0]->getSendingId());
        self::assertSame("2026-12-01T10:00:00+01:00", $list[0]->getScheduledDateTime()?->format(DATE_RFC3339));
        self::assertNull($list[1]->getScheduledDateTime());
        self::assertSame(3, $list[0]->getNbSMS());
        self::assertSame(4.5, $list[0]->getCost());
        self::assertSame("", $list[0]->getMessage());
        self::assertSame("Promo", $list[0]->getCampaign());
        self::assertNull($client->sendAPI->getScheduled());
    }

    public function testDeleteScheduled(): void
    {
        $client = $this->client([self::json(["Code" => 200, "Message" => "OK"]), self::error(404, "SendingId not found")]);
        self::assertTrue($client->sendAPI->deleteScheduled("s1"));
        $this->assertRoute("DELETE", "/scheduled");
        self::assertSame(["sendingid" => "s1"], $this->query());
        $e = self::catchException(fn() => $client->sendAPI->deleteScheduled("unknown"));
        self::assertSame(404, $e->getCode());
    }

    public function testInvalidUtf8BecomesOxiSmsException(): void
    {
        $client = $this->client([]);
        $e = self::catchException(fn() => $client->sendAPI->send((new Message())->setMessage("\xB1\x31")->addRecipientPhoneNumber("+33600000001")));
        self::assertSame(0, $e->getCode());
        self::assertCount(0, $this->history);
    }

}
