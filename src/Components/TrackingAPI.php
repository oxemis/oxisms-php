<?php

namespace Oxemis\OxiSms\Components;

use DateTimeInterface;
use Generator;
use Oxemis\OxiSms\Objects\MessageStatus;
use Oxemis\OxiSms\Objects\Reply;
use Oxemis\OxiSms\Objects\StatisticsResult;
use Oxemis\OxiSms\Objects\StatusDefinition;
use Oxemis\OxiSms\Objects\StatusPage;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;
use stdClass;

/**
 * Follow your messages: delivery status, replies of your recipients, statistics per sending.
 * Reached with $client->trackingAPI. API routes: https://api.oxisms.com/doc/#/tracking
 */
class TrackingAPI extends Component
{

    /** Largest page of /status over a period (and default size). */
    public const STATUS_PAGE_MAX = 10000;

    /** Longest period accepted by /status and /replies, in days. */
    public const PERIOD_MAX_DAYS = 31;

    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Status of every message of a sending (GET /status?sendingid=).
     *
     * @param string $sendingId ID of the sending (Sending::getSendingId()).
     * @return list<MessageStatus> Empty if there is no information (yet).
     * @throws OxiSmsException
     */
    public function getStatusBySendingId(string $sendingId): array
    {
        return $this->getStatus($sendingId);
    }

    /**
     * Status of one message (GET /status?token=).
     *
     * @param string $token ID of the message (SendingRecipient::getToken() in the answer of send()).
     * @return MessageStatus|null Null if the message is unknown.
     * @throws OxiSmsException
     */
    public function getStatusByToken(string $token): ?MessageStatus
    {
        $list = $this->getStatus(null, $token);
        return $list[0] ?? null;
    }

    /**
     * Status of the messages sent to a phone number (GET /status?recipient=).
     *
     * @param string $recipient Phone number, in international MSISDN format (e.g. "33601020304").
     * @return list<MessageStatus>
     * @throws OxiSmsException
     */
    public function getStatusByRecipient(string $recipient): array
    {
        return $this->getStatus(null, null, $recipient);
    }

    /**
     * Status of messages, by sending, message and/or recipient (GET /status). At least one criterion is required.
     *
     * @param string|null $sendingId ID of the sending.
     * @param string|null $token     ID of a message.
     * @param string|null $recipient Phone number of the recipient (MSISDN format).
     * @return list<MessageStatus>   Empty if there is no information.
     * @throws OxiSmsException       Code 400 if no criterion is given.
     */
    public function getStatus(?string $sendingId = null, ?string $token = null, ?string $recipient = null): array
    {
        $query = ["sendingid" => self::nonEmpty($sendingId), "token" => self::nonEmpty($token), "recipient" => self::nonEmpty($recipient)];
        if (count(array_filter($query)) === 0) {
            throw new OxiSmsException("A sending ID, a token or a recipient is required.", 400);
        }
        return MessageStatus::mapList($this->call("GET", "/status", $query)->json());
    }

    /**
     * One page of the status of all the messages sent over a period (GET /status?start=&end=).
     *
     * @param DateTimeInterface $start Start of the period (included).
     * @param DateTimeInterface $end   End of the period (excluded). The period can't exceed 31 days.
     * @param int|null $after          getNextAfter() of the previous page (null for the first page).
     * @param int|null $limit          Messages per page, 1 to 10000 (default 10000).
     * @return StatusPage              Statuses, in the order of the sendings, and the value to get the next page.
     * @throws OxiSmsException         Code 400 for invalid dates or a period longer than 31 days.
     */
    public function getStatusPage(DateTimeInterface $start, DateTimeInterface $end, ?int $after = null, ?int $limit = null): StatusPage
    {
        $response = $this->call("GET", "/status", [
            "start" => self::formatDate($start),
            "end" => self::formatDate($end),
            "after" => $after,
            "limit" => $limit,
        ]);
        $next = $response->getHeader("X-Next-After");
        $next = (!is_null($next) && ctype_digit(trim($next))) ? (int)trim($next) : null;
        return new StatusPage(MessageStatus::mapList($response->json()), $next);
    }

    /**
     * Status of all the messages sent over a period, reading every page for you (GET /status?start=&end=).
     *
     * Pages are requested as you iterate:
     *   foreach ($client->trackingAPI->getStatusForPeriod($start, $end) as $status) { ... }
     *
     * @param DateTimeInterface $start Start of the period (included).
     * @param DateTimeInterface $end   End of the period (excluded). The period can't exceed 31 days.
     * @param int|null $pageSize       Messages per request, 1 to 10000 (default 10000).
     * @return Generator<int, MessageStatus>
     * @throws OxiSmsException
     */
    public function getStatusForPeriod(DateTimeInterface $start, DateTimeInterface $end, ?int $pageSize = null): Generator
    {
        $after = null;
        do {
            $page = $this->getStatusPage($start, $end, $after, $pageSize);
            foreach ($page as $status) {
                yield $status;
            }
            $after = $page->getNextAfter();
        } while (!is_null($after));
    }

    /**
     * All the possible statuses of a message, with their descriptions (GET /status/list).
     *
     * @return list<StatusDefinition>
     * @throws OxiSmsException
     */
    public function getStatusList(): array
    {
        return StatusDefinition::mapList($this->call("GET", "/status/list")->json());
    }

    /**
     * Replies to a sending (GET /replies?sendingid=). Only for messages sent with Message::setAllowReply(true).
     *
     * @param string $sendingId ID of the sending.
     * @return list<Reply>      Empty if there is no reply (yet).
     * @throws OxiSmsException
     */
    public function getRepliesForSending(string $sendingId): array
    {
        return $this->getReplies($sendingId);
    }

    /**
     * Replies to one message (GET /replies?token=).
     *
     * @param string $token ID of the message (SendingRecipient::getToken()).
     * @return list<Reply>
     * @throws OxiSmsException
     */
    public function getRepliesForMessage(string $token): array
    {
        return $this->getReplies(null, $token);
    }

    /**
     * All the replies received over a period, on their reception date (GET /replies?start=&end=).
     *
     * @param DateTimeInterface $start Start of the period (included).
     * @param DateTimeInterface $end   End of the period (excluded). The period can't exceed 31 days.
     * @return list<Reply>
     * @throws OxiSmsException         Code 400 for invalid dates or a period longer than 31 days.
     */
    public function getRepliesForPeriod(DateTimeInterface $start, DateTimeInterface $end): array
    {
        return $this->getReplies(null, null, $start, $end);
    }

    /**
     * Replies of your recipients (GET /replies), by sending, message and/or period. At least one criterion
     * is required; start and end go together.
     *
     * @param string|null $sendingId
     * @param string|null $token
     * @param DateTimeInterface|null $start
     * @param DateTimeInterface|null $end
     * @return list<Reply>
     * @throws OxiSmsException
     */
    public function getReplies(?string $sendingId = null, ?string $token = null, ?DateTimeInterface $start = null, ?DateTimeInterface $end = null): array
    {
        if (is_null($start) !== is_null($end)) {
            throw new OxiSmsException("start and end are required together.", 400);
        }
        $query = [
            "sendingid" => self::nonEmpty($sendingId),
            "token" => self::nonEmpty($token),
            "start" => self::formatDate($start),
            "end" => self::formatDate($end),
        ];
        if (count(array_filter($query)) === 0) {
            throw new OxiSmsException("A sending ID, a token, or a period (start and end) is required.", 400);
        }
        return Reply::mapList($this->call("GET", "/replies", $query)->json());
    }

    /**
     * Delivery counters of one or more sendings (GET /statistics?sendingid=).
     * Unknown sendings are not an error: see StatisticsResult::getSendingIdsNotFound().
     *
     * @param array<string>|string $sendingIds One ID, a list of IDs, or IDs separated by commas.
     * @return StatisticsResult
     * @throws OxiSmsException
     */
    public function getStatistics(array|string $sendingIds): StatisticsResult
    {
        $ids = is_string($sendingIds) ? explode(",", $sendingIds) : $sendingIds;
        $ids = array_values(array_filter(array_map(static fn($id) => trim((string)$id), $ids), static fn($id) => $id !== ""));
        if (count($ids) === 0) {
            throw new OxiSmsException("At least one sending ID is required.", 400);
        }
        return $this->statistics(["sendingid" => implode(",", $ids)]);
    }

    /**
     * Delivery counters of all the sendings made over a period (GET /statistics?start=&end=).
     *
     * With only one date, the other one is 30 days apart; the start can't be more than 365 days ago
     * (the API moves it if needed: see StatisticsResult::getStartDate()).
     *
     * @param DateTimeInterface|null $start Minimum sending date.
     * @param DateTimeInterface|null $end   Maximum sending date.
     * @return StatisticsResult             Empty if no sending was made over the period.
     * @throws OxiSmsException
     */
    public function getStatisticsForPeriod(?DateTimeInterface $start = null, ?DateTimeInterface $end = null): StatisticsResult
    {
        if (is_null($start) && is_null($end)) {
            throw new OxiSmsException("start and/or end is required.", 400);
        }
        return $this->statistics(["start" => self::formatDate($start), "end" => self::formatDate($end)]);
    }

    /**
     * @param array<string, string|null> $query
     * @throws OxiSmsException
     */
    private function statistics(array $query): StatisticsResult
    {
        $result = $this->call("GET", "/statistics", $query)->json();
        return StatisticsResult::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

    private static function nonEmpty(?string $value): ?string
    {
        return (is_null($value) || trim($value) === "") ? null : trim($value);
    }

}
