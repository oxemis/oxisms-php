<?php

namespace Oxemis\OxiSms\Objects;

use ArrayIterator;
use Countable;
use DateTime;
use IteratorAggregate;
use stdClass;
use Traversable;

/**
 * Answer of GET /statistics: one SendingStatistics per sending, the period actually used
 * (period mode) and the requested sendings that were not found.
 *
 * @implements IteratorAggregate<int, SendingStatistics>
 */
class StatisticsResult extends ApiObject implements IteratorAggregate, Countable
{

    private ?DateTime $startDate = null;
    private ?DateTime $endDate = null;

    /** @var list<SendingStatistics> */
    private array $sendings = [];

    /** @var list<string> */
    private array $sendingIdsNotFound = [];

    /**
     * Statistics of each sending found.
     *
     * @return list<SendingStatistics>
     */
    public function getSendings(): array
    {
        return $this->sendings;
    }

    protected function setData(mixed $value): void
    {
        $this->sendings = SendingStatistics::mapList($value);
    }

    /**
     * Start of the period actually used by the API (period mode only, null otherwise).
     */
    public function getStartDate(): ?DateTime
    {
        return $this->startDate;
    }

    /**
     * End of the period actually used by the API (period mode only, null otherwise).
     */
    public function getEndDate(): ?DateTime
    {
        return $this->endDate;
    }

    protected function setQuery(mixed $value): void
    {
        if ($value instanceof stdClass) {
            $query = array_change_key_case(get_object_vars($value), CASE_LOWER);
            $this->startDate = self::toDateTime($query["x-startdate"] ?? null);
            $this->endDate = self::toDateTime($query["x-enddate"] ?? null);
        }
    }

    /**
     * Requested sending IDs with no result (unknown, deleted, or belonging to another account).
     *
     * @return list<string>
     */
    public function getSendingIdsNotFound(): array
    {
        return $this->sendingIdsNotFound;
    }

    protected function setSendingIdsNotFound(mixed $value): void
    {
        $list = is_array($value) ? self::toStringList($value) : explode(",", self::toStr($value));
        $this->sendingIdsNotFound = array_values(array_filter(array_map("trim", $list), static fn($id) => $id !== ""));
    }

    /**
     * Sum of the counters of all the sendings.
     *
     * @return array{NbMessages: int, NbDelivered: int, NbFailed: int, NbPending: int, NbScheduled: int, NbCancelled: int, TotalCost: float}
     */
    public function getTotals(): array
    {
        $totals = ["NbMessages" => 0, "NbDelivered" => 0, "NbFailed" => 0, "NbPending" => 0, "NbScheduled" => 0, "NbCancelled" => 0, "TotalCost" => 0.0];
        foreach ($this->sendings as $s) {
            $totals["NbMessages"] += $s->getNbMessages();
            $totals["NbDelivered"] += $s->getNbDelivered();
            $totals["NbFailed"] += $s->getNbFailed();
            $totals["NbPending"] += $s->getNbPending();
            $totals["NbScheduled"] += $s->getNbScheduled();
            $totals["NbCancelled"] += $s->getNbCancelled();
            $totals["TotalCost"] += $s->getTotalCost();
        }
        return $totals;
    }

    public function count(): int
    {
        return count($this->sendings);
    }

    /**
     * @return Traversable<int, SendingStatistics>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->sendings);
    }

}
