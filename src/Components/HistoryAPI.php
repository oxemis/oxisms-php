<?php

namespace Oxemis\OxiSms\Components;

use DateTimeInterface;
use InvalidArgumentException;
use Oxemis\OxiSms\Objects\HistoryEntry;
use Oxemis\OxiSms\Objects\HistoryResult;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;
use stdClass;

/**
 * The sendings made on your account (campaigns and API sendings). Reached with $client->historyAPI.
 * API route: https://api.oxisms.com/doc/#/history
 */
class HistoryAPI extends Component
{

    /** Filter on the type: every sending (default). */
    public const TYPE_ALL = "all";

    /** Filter on the type: campaigns, sent from the OxiSMS software or from the OxiSMS web application. */
    public const TYPE_CAMPAIGN = "campaign";

    /** Filter on the type: what your own program sent through the API. */
    public const TYPE_API = "api";

    /** Filter on the tool: the OxiSMS software installed on a computer. */
    public const SOURCE_SOFTWARE = "software";

    /** Filter on the tool: the OxiSMS web application (sms.oxemis.com). */
    public const SOURCE_APP = "app";

    /** Filter on the tool: your own program calling the API. */
    public const SOURCE_API = "api";

    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Sendings made over a period (GET /history).
     *
     * Dates: with no date, the last 7 days; with only one date, the other one is 7 days apart (never
     * after now). The start can't be more than 700 days ago (the API moves it if needed): the period
     * actually used is given by HistoryResult::getStartDate() and getEndDate().
     *
     * @param DateTimeInterface|null $start  Minimum sending date.
     * @param DateTimeInterface|null $end    Maximum sending date.
     * @param string|null $type              TYPE_ALL (default), TYPE_CAMPAIGN or TYPE_API.
     * @param string|null $source            SOURCE_SOFTWARE, SOURCE_APP or SOURCE_API (default: all).
     * @return HistoryResult                 Empty if no sending was made over the period.
     * @throws OxiSmsException
     * @throws InvalidArgumentException      If $type or $source is not one of the constants.
     */
    public function getHistory(?DateTimeInterface $start = null, ?DateTimeInterface $end = null, ?string $type = null, ?string $source = null): HistoryResult
    {
        return $this->history(self::query($start, $end, $type, $source));
    }

    /**
     * One sending, searched in the sendings of a period (GET /history?sendingid=).
     *
     * The search is limited to the period (by default the last 7 days, see getHistory()): give the
     * dates when the sending is older.
     *
     * @param string $sendingId               ID of the sending.
     * @param DateTimeInterface|null $start   Minimum sending date.
     * @param DateTimeInterface|null $end     Maximum sending date.
     * @return HistoryEntry|null              Null if the sending is not found in the period.
     * @throws OxiSmsException
     */
    public function getSending(string $sendingId, ?DateTimeInterface $start = null, ?DateTimeInterface $end = null): ?HistoryEntry
    {
        $query = self::query($start, $end, null, null);
        $query["sendingid"] = $sendingId;
        return $this->history($query)->getEntries()[0] ?? null;
    }

    /**
     * @param array<string, string|null> $query
     * @throws OxiSmsException
     */
    private function history(array $query): HistoryResult
    {
        $result = $this->call("GET", "/history", $query)->json();
        return HistoryResult::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

    /**
     * @return array<string, string|null>
     */
    private static function query(?DateTimeInterface $start, ?DateTimeInterface $end, ?string $type, ?string $source): array
    {
        if (!is_null($type) && !in_array(strtolower($type), [self::TYPE_ALL, self::TYPE_CAMPAIGN, self::TYPE_API], true)) {
            throw new InvalidArgumentException("Invalid type '$type' (expected 'all', 'campaign' or 'api').");
        }
        if (!is_null($source) && !in_array(strtolower($source), [self::SOURCE_SOFTWARE, self::SOURCE_APP, self::SOURCE_API], true)) {
            throw new InvalidArgumentException("Invalid source '$source' (expected 'software', 'app' or 'api').");
        }
        return [
            "start" => self::formatDate($start),
            "end" => self::formatDate($end),
            "type" => is_null($type) ? null : strtolower($type),
            "source" => is_null($source) ? null : strtolower($source),
        ];
    }

}
