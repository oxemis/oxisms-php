<?php

namespace Oxemis\OxiSms\Objects;

/**
 * Your custom senders, by status, as returned by GET /senders (https://api.oxisms.com/doc/#/senders).
 */
class Senders extends ApiObject
{

    /** @var list<string> */
    private array $validated = [];

    /** @var list<string> */
    private array $pending = [];

    /** @var list<string> */
    private array $blocked = [];

    /**
     * Senders validated by our team: they can be used with Message::setSender().
     *
     * @return list<string>
     */
    public function getValidated(): array
    {
        return $this->validated;
    }

    protected function setOK(mixed $value): void
    {
        $this->validated = self::toStringList($value);
    }

    /**
     * Senders waiting for the validation of our team: they can't be used yet.
     *
     * @return list<string>
     */
    public function getPending(): array
    {
        return $this->pending;
    }

    protected function setPENDING(mixed $value): void
    {
        $this->pending = self::toStringList($value);
    }

    /**
     * Senders refused by our team (contact the support to know why).
     *
     * @return list<string>
     */
    public function getBlocked(): array
    {
        return $this->blocked;
    }

    protected function setBLOCKED(mixed $value): void
    {
        $this->blocked = self::toStringList($value);
    }

    /**
     * True if this sender is validated and can be used (names compared without case).
     */
    public function isValidated(string $sender): bool
    {
        foreach ($this->validated as $validated) {
            if (strcasecmp($validated, $sender) === 0) {
                return true;
            }
        }
        return false;
    }

}
