<?php

namespace Oxemis\OxiSms\Objects;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * One page of statuses over a period (GET /status?start=&end=), in the order of the sendings.
 *
 * When hasMore() is true, ask for the next page with the same period and
 * $after = getNextAfter() (TrackingAPI::getStatusPage()), or let TrackingAPI::getStatusForPeriod()
 * do it for you.
 *
 * @implements IteratorAggregate<int, MessageStatus>
 */
class StatusPage implements IteratorAggregate, Countable
{

    /** @var list<MessageStatus> */
    private array $statuses;

    private ?int $nextAfter;

    /**
     * @param list<MessageStatus> $statuses
     * @param int|null $nextAfter
     */
    public function __construct(array $statuses = [], ?int $nextAfter = null)
    {
        $this->statuses = $statuses;
        $this->nextAfter = $nextAfter;
    }

    /**
     * @return list<MessageStatus>
     */
    public function getStatuses(): array
    {
        return $this->statuses;
    }

    /**
     * Value to give as $after to get the next page (the "X-Next-After" header), null on the last page.
     */
    public function getNextAfter(): ?int
    {
        return $this->nextAfter;
    }

    /**
     * True if more statuses remain after this page.
     */
    public function hasMore(): bool
    {
        return !is_null($this->nextAfter);
    }

    public function count(): int
    {
        return count($this->statuses);
    }

    /**
     * @return Traversable<int, MessageStatus>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->statuses);
    }

}
