<?php

namespace Oxemis\OxiSms\Objects;

use stdClass;

/**
 * Result of an addition or a removal ({"OK": [...], "ERRORS": ...}): senders (/senders),
 * unsubscribe list (/blacklist) and bounce list (/bouncelist).
 *
 * The API answers "200 OK" even when some items were refused: check isSuccess() or getErrors().
 */
class ListUpdateResult extends ApiObject
{

    /** @var list<string> */
    private array $ok = [];

    /** @var array<int|string, string> */
    private array $errors = [];

    /**
     * Items (phone numbers or senders) that were added or removed.
     *
     * @return list<string>
     */
    public function getOK(): array
    {
        return $this->ok;
    }

    protected function setOK(mixed $value): void
    {
        $this->ok = self::toStringList($value);
    }

    /**
     * Items that were refused, with the reason when the API gives one.
     * For senders, the keys are the refused senders and the values the reasons
     * (e.g. ["My Sender" => "Invalid sender: must be alphanumeric, no spaces, and 11 characters max."]).
     *
     * @return array<int|string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    protected function setERRORS(mixed $value): void
    {
        if ($value instanceof stdClass) {
            $value = get_object_vars($value);
        }
        $errors = [];
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if ($item instanceof stdClass || is_array($item)) {
                    $item = json_encode($item) ?: "";
                }
                $errors[$key] = self::toStr($item);
            }
        }
        $this->errors = $errors;
    }

    /**
     * True if every item was accepted (no error).
     */
    public function isSuccess(): bool
    {
        return count($this->errors) === 0;
    }

}
