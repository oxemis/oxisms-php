<?php

namespace Oxemis\OxiSms\Objects;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Entries of your unsubscribe list or of your bounce list, with their details.
 *
 * Can be used directly in a foreach and with count().
 *
 * @implements IteratorAggregate<int, ExclusionEntry>
 */
class ExclusionList implements IteratorAggregate, Countable
{

    /** @var list<ExclusionEntry> */
    private array $entries;

    private ?bool $detailsComplete;

    /**
     * @param list<ExclusionEntry> $entries
     * @param bool|null $detailsComplete
     */
    public function __construct(array $entries = [], ?bool $detailsComplete = null)
    {
        $this->entries = $entries;
        $this->detailsComplete = $detailsComplete;
    }

    /**
     * @return list<ExclusionEntry>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /**
     * True when every entry carries its details (date added and source), false when some could
     * not be retrieved yet (their getDateAdded() and getSource() are null: ask again later),
     * null when the details were not requested.
     */
    public function isDetailsComplete(): ?bool
    {
        return $this->detailsComplete;
    }

    /**
     * Highest ID of the list (to give as $lastId next time), or null if the list is empty.
     */
    public function getLastId(): ?int
    {
        $ids = array_map(static fn(ExclusionEntry $e) => $e->getId(), $this->entries);
        return count($ids) > 0 ? max($ids) : null;
    }

    public function count(): int
    {
        return count($this->entries);
    }

    /**
     * @return Traversable<int, ExclusionEntry>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->entries);
    }

}
