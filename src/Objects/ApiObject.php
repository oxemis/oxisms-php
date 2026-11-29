<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;
use DateTimeZone;
use Exception;
use stdClass;

/**
 * Base class of the objects built from the JSON answers of the API.
 *
 * Mapping rules:
 * - each JSON field "Xxx" is given to the setter "setXxx" when it exists (names compared without case);
 * - unknown fields are ignored (the API may add new ones);
 * - setters accept anything the API may send (null, a number as a string...): no getter ever fails,
 *   a missing field gives the default value of the property.
 *
 * @phpstan-consistent-constructor
 */
abstract class ApiObject
{

    /** Time zone of the calendar days sent by the API (e.g. CreditsValidBefore). */
    public const API_TIMEZONE = "Europe/Paris";

    public function __construct()
    {
    }

    /**
     * This method is used to transform stdClass objects (returned by calling the api) into
     * ApiObjects. If a class needs a special transformation it can declare a "myMapFromStdClass"
     * method. This method will be called automatically.
     *
     * @param stdClass $s
     * @return static
     */
    public static function mapFromStdClass(stdClass $s)
    {

        $o = new static();

        foreach (get_object_vars($s) as $property => $value) {
            $setter = "set" . $property;
            // method_exists() and method calls ignore the case of the name
            if (preg_match('/^[A-Za-z0-9_]+$/', (string)$property) && method_exists($o, $setter)) {
                $o->{$setter}($value);
            }
        }

        // That method allows custom object loading
        // For example for JSON object with sub structures
        if (method_exists($o, "myMapFromStdClass")) {
            $o->{"myMapFromStdClass"}($s);
        }

        return $o;

    }

    /**
     * Map a JSON list (array of stdClass) into a list of objects; anything else gives an empty list.
     *
     * @param mixed $list
     * @return list<static>
     */
    public static function mapList(mixed $list): array
    {
        $result = [];
        if (is_array($list)) {
            foreach ($list as $item) {
                if ($item instanceof stdClass) {
                    $result[] = static::mapFromStdClass($item);
                }
            }
        }
        return $result;
    }

    protected static function toStr(mixed $value, string $default = ""): string
    {
        return is_scalar($value) ? (string)$value : $default;
    }

    protected static function toNullableStr(mixed $value): ?string
    {
        return is_scalar($value) ? (string)$value : null;
    }

    protected static function toNullableFloat(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        if (is_string($value)) {
            $value = str_replace(",", ".", trim($value));
            if (is_numeric($value)) {
                return (float)$value;
            }
        }
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }
        return null;
    }

    protected static function toFloat(mixed $value, float $default = 0.0): float
    {
        return self::toNullableFloat($value) ?? $default;
    }

    protected static function toNullableInt(mixed $value): ?int
    {
        $float = self::toNullableFloat($value);
        return is_null($float) ? null : (int)$float;
    }

    protected static function toInt(mixed $value, int $default = 0): int
    {
        return self::toNullableInt($value) ?? $default;
    }

    protected static function toNullableBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value != 0;
        }
        if (is_string($value)) {
            $value = strtolower(trim($value));
            if (in_array($value, ["1", "true", "yes", "on"], true)) {
                return true;
            }
            if (in_array($value, ["0", "false", "no", "off", ""], true)) {
                return false;
            }
        }
        return null;
    }

    protected static function toBool(mixed $value, bool $default = false): bool
    {
        return self::toNullableBool($value) ?? $default;
    }

    /**
     * An instant sent by the API (RFC 3339, with its offset), or null if empty or unreadable.
     */
    protected static function toDateTime(mixed $value): ?DateTime
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === "" || str_starts_with($value, "0000-00-00")) {
            return null;
        }
        try {
            return new DateTime($value, new DateTimeZone(self::API_TIMEZONE));
        } catch (Exception) {
            return null;
        }
    }

    /**
     * A calendar day sent by the API ("YYYY-MM-DD"), as that day at 0:00 in Paris time, or null.
     */
    protected static function toParisDay(mixed $value): ?DateTime
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === "" || str_starts_with($value, "0000-00-00")) {
            return null;
        }
        $paris = new DateTimeZone(self::API_TIMEZONE);
        $day = DateTime::createFromFormat("!Y-m-d", substr($value, 0, 10), $paris);
        if ($day === false) {
            $date = self::toDateTime($value);
            if (is_null($date)) {
                return null;
            }
            $day = $date->setTimezone($paris)->setTime(0, 0);
        }
        return $day;
    }

    /**
     * A list of strings (non scalar items are ignored).
     *
     * @return list<string>
     */
    protected static function toStringList(mixed $value): array
    {
        $list = [];
        if (is_array($value)) {
            foreach ($value as $item) {
                if (is_scalar($item)) {
                    $list[] = (string)$item;
                }
            }
        }
        return $list;
    }

    /**
     * JSON objects (stdClass) turned into associative arrays, recursively.
     *
     * @return array<mixed>|null
     */
    protected static function toAssocArray(mixed $value): ?array
    {
        if ($value instanceof stdClass) {
            $value = get_object_vars($value);
        }
        if (!is_array($value)) {
            return null;
        }
        $result = [];
        foreach ($value as $key => $item) {
            $result[$key] = ($item instanceof stdClass || is_array($item)) ? self::toAssocArray($item) : $item;
        }
        return $result;
    }

    /**
     * A JSON list kept as received (stdClass items), anything else gives an empty list.
     *
     * @return list<mixed>
     */
    protected static function toRawList(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

}
