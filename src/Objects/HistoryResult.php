<?php

namespace Oxemis\OxiSms\Objects;

use ArrayIterator;
use Countable;
use DateTime;
use IteratorAggregate;
use stdClass;
use Traversable;

/**
 * Answer of GET /history: the sendings of the period, and the period actually used by the API.
 *
 * @implements IteratorAggregate<int, HistoryEntry>
 */
class HistoryResult extends ApiObject implements IteratorAggregate, Countable
{

    private ?DateTime $startDate = null;
    private ?DateTime $endDate = null;

    /** @var list<HistoryEntry> */
    private array $entries = [];

    /**
     * @return list<HistoryEntry>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /**
     * The API sends a list, or a single object when filtered on a sending ID: both are read.
     */
    protected function setData(mixed $value): void
    {
        if ($value instanceof stdClass) {
            $value = [$value];
        }
        $this->entries = HistoryEntry::mapList($value);
    }

    /** Start of the period actually used by the API. */
    public function getStartDate(): ?DateTime
    {
        return $this->startDate;
    }

    /** End of the period actually used by the API. */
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

    public function count(): int
    {
        return count($this->entries);
    }

    /**
     * @return Traversable<int, HistoryEntry>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->entries);
    }

}
