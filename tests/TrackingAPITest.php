<?php

namespace Oxemis\OxiSms\Tests;

use DateTime;
use Oxemis\OxiSms\Objects\MessageStatus;

class TrackingAPITest extends ApiTestCase
{

    /**
     * @return array<string, mixed>
     */
    private static function statusItem(string $token, string $state = "delivered"): array
    {
        return [
            "SendingId" => "s1", "Token" => $token, "Sender" => null, "Recipient" => "33600000001", "Message" => "Hi",
            "StatusCode" => "0", "StatusDesc" => "Message received", "StatusDescFr" => "Message reçu", "StatusState" => $state,
            "StatusUpdatedOn" => "2026-11-20T10:00:05+01:00", "SentOn" => "2026-11-20T10:00:00+01:00", "ScheduledDate" => null,
        ];
    }

    public function testStatusBySendingTokenAndRecipient(): void
    {
        $client = $this->client([self::json([self::statusItem("t1"), self::statusItem("t2", "failed")]), self::json([self::statusItem("t1")]), self::noContent(), self::json([self::statusItem("t1")])]);

        $list = $client->trackingAPI->getStatusBySendingId("s1");
        $this->assertRoute("GET", "/status");
        self::assertSame(["sendingid" => "s1"], $this->query());
        self::assertCount(2, $list);
        self::assertTrue($list[0]->isDelivered());
        self::assertSame(0, $list[0]->getStatusCode());
        self::assertSame("Message reçu", $list[0]->getStatusDescFr());
        self::assertSame("2026-11-20T10:00:00+01:00", $list[0]->getSentOn()?->format(DATE_RFC3339));
        self::assertNull($list[0]->getScheduledDate());
        self::assertSame(MessageStatus::STATE_FAILED, $list[1]->getStatusState());

        self::assertSame("t1", $client->trackingAPI->getStatusByToken("t1")?->getToken());
        self::assertSame(["token" => "t1"], $this->query());
        self::assertNull($client->trackingAPI->getStatusByToken("unknown"));

        self::assertCount(1, $client->trackingAPI->getStatusByRecipient("33600000001"));
        self::assertSame(["recipient" => "33600000001"], $this->query());
    }

    public function testStatusWithoutCriterionIsRefusedWithoutRequest(): void
    {
        $client = $this->client([]);
        $e = self::catchException(fn() => $client->trackingAPI->getStatus(" "));
        self::assertSame(400, $e->getCode());
        self::assertCount(0, $this->history);
    }

    public function testStatusOverAPeriodReadsEveryPage(): void
    {
        $client = $this->client([
            self::json([self::statusItem("t1"), self::statusItem("t2")], 200, ["X-Next-After" => "1234"]),
            self::json([self::statusItem("t3")]),
        ]);
        $start = new DateTime("2026-11-01T00:00:00+01:00");
        $end = new DateTime("2026-12-01T00:00:00+01:00");
        $tokens = [];
        foreach ($client->trackingAPI->getStatusForPeriod($start, $end, 2) as $status) {
            $tokens[] = $status->getToken();
        }
        self::assertSame(["t1", "t2", "t3"], $tokens);
        self::assertSame(["start" => "2026-11-01T00:00:00+01:00", "end" => "2026-12-01T00:00:00+01:00", "limit" => "2"], $this->query(0));
        self::assertSame(["start" => "2026-11-01T00:00:00+01:00", "end" => "2026-12-01T00:00:00+01:00", "after" => "1234", "limit" => "2"], $this->query(1));
    }

    public function testStatusPage(): void
    {
        $client = $this->client([self::json([self::statusItem("t1")], 200, ["X-Next-After" => "99"]), self::noContent()]);
        $page = $client->trackingAPI->getStatusPage(new DateTime("2026-11-01"), new DateTime("2026-11-02"));
        self::assertTrue($page->hasMore());
        self::assertSame(99, $page->getNextAfter());
        self::assertCount(1, $page);
        $last = $client->trackingAPI->getStatusPage(new DateTime("2026-11-01"), new DateTime("2026-11-02"), 99);
        self::assertFalse($last->hasMore());
        self::assertCount(0, $last->getStatuses());
    }

    public function testStatusList(): void
    {
        $client = $this->client([self::json([["StatusCode" => 0, "StatusDesc" => "Message received", "StatusDescDetail" => "Received on the phone.", "StatusDescFr" => "Message reçu", "StatusDescDetailFr" => "Reçu sur le mobile."]])]);
        $list = $client->trackingAPI->getStatusList();
        $this->assertRoute("GET", "/status/list");
        self::assertSame(0, $list[0]->getStatusCode());
        self::assertSame("Received on the phone.", $list[0]->getStatusDescDetail());
        self::assertSame("Reçu sur le mobile.", $list[0]->getStatusDescDetailFr());
    }

    public function testReplies(): void
    {
        $reply = ["SendingId" => "s1", "Token" => "t1", "From" => "33600000001", "Message" => "YES", "ReceivedOn" => "2026-11-20T11:00:00+01:00"];
        $client = $this->client([self::json([$reply]), self::json([$reply]), self::json([$reply]), self::noContent()]);

        $replies = $client->trackingAPI->getRepliesForSending("s1");
        $this->assertRoute("GET", "/replies");
        self::assertSame(["sendingid" => "s1"], $this->query());
        self::assertSame("YES", $replies[0]->getMessage());
        self::assertSame("33600000001", $replies[0]->getFrom());
        self::assertSame("2026-11-20T11:00:00+01:00", $replies[0]->getReceivedOn()?->format(DATE_RFC3339));

        $client->trackingAPI->getRepliesForMessage("t1");
        self::assertSame(["token" => "t1"], $this->query());

        $client->trackingAPI->getRepliesForPeriod(new DateTime("2026-11-01T00:00:00+01:00"), new DateTime("2026-11-08T00:00:00+01:00"));
        self::assertSame(["start" => "2026-11-01T00:00:00+01:00", "end" => "2026-11-08T00:00:00+01:00"], $this->query());

        self::assertSame([], $client->trackingAPI->getRepliesForSending("s2"));
    }

    public function testRepliesNeedBothDates(): void
    {
        $client = $this->client([]);
        $e = self::catchException(fn() => $client->trackingAPI->getReplies(null, null, new DateTime()));
        self::assertSame(400, $e->getCode());
        self::assertCount(0, $this->history);
    }

    public function testStatistics(): void
    {
        $stats = ["SendingId" => "s1", "CampaignId" => "c1", "NbMessages" => 10, "NbDelivered" => 7, "NbFailed" => 1, "NbPending" => 2, "NbScheduled" => 0, "NbCancelled" => 0, "TotalCost" => 10.5, "FirstSentOn" => "2026-11-20T10:00:00+01:00", "LastStatusOn" => null];
        $client = $this->client([
            self::json(["query" => [], "data" => [$stats], "SendingIdsNotFound" => "s9"]),
            self::json(["query" => ["x-startdate" => "2026-11-01T00:00:00+01:00", "x-enddate" => "2026-12-01T00:00:00+01:00"], "data" => [$stats, $stats], "SendingIdsNotFound" => ""]),
            self::noContent(),
        ]);

        $result = $client->trackingAPI->getStatistics(["s1", "s9"]);
        $this->assertRoute("GET", "/statistics");
        self::assertSame(["sendingid" => "s1,s9"], $this->query());
        self::assertCount(1, $result);
        self::assertSame(["s9"], $result->getSendingIdsNotFound());
        $s = $result->getSendings()[0];
        self::assertSame("c1", $s->getCampaignId());
        self::assertSame(7, $s->getNbDelivered());
        self::assertSame(10.5, $s->getTotalCost());
        self::assertNull($s->getLastStatusOn());
        self::assertNull($result->getStartDate());

        $period = $client->trackingAPI->getStatisticsForPeriod(new DateTime("2026-11-01T00:00:00+01:00"));
        self::assertSame(["start" => "2026-11-01T00:00:00+01:00"], $this->query());
        self::assertSame("2026-12-01T00:00:00+01:00", $period->getEndDate()?->format(DATE_RFC3339));
        self::assertSame([], $period->getSendingIdsNotFound());
        self::assertSame(20, $period->getTotals()["NbMessages"]);
        self::assertSame(21.0, $period->getTotals()["TotalCost"]);

        self::assertCount(0, $client->trackingAPI->getStatisticsForPeriod(null, new DateTime()));
    }

}
