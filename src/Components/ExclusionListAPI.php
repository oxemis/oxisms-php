<?php

namespace Oxemis\OxiSms\Components;

use Oxemis\OxiSms\Objects\ExclusionEntry;
use Oxemis\OxiSms\Objects\ExclusionList;
use Oxemis\OxiSms\Objects\ListUpdateResult;
use Oxemis\OxiSms\OxiSmsException;
use stdClass;

/**
 * Common code of the unsubscribe list (/blacklist) and of the bounce list (/bouncelist):
 * both routes have the same parameters and answers.
 */
abstract class ExclusionListAPI extends Component
{

    /**
     * Phone numbers of the list, indexed by their ID (legacy format), or null if the list is empty.
     *
     * @return array<int, string>|null
     * @throws OxiSmsException
     */
    protected function fetchPhoneNumbers(string $route, int $lastId): ?array
    {
        $result = self::items($this->call("GET", $route, ["lastid" => $lastId])->json());
        if (!is_array($result)) {
            return null;
        }
        $list = [];
        foreach (ExclusionEntry::mapList($result) as $entry) {
            $list[$entry->getId()] = $entry->getPhoneNumber();
        }
        return $list;
    }

    /**
     * @throws OxiSmsException
     */
    protected function fetchEntries(string $route, int $lastId, bool $withDetails): ExclusionList
    {
        $response = $this->call("GET", $route, ["lastid" => $lastId, "details" => $withDetails ? "1" : null]);
        $entries = ExclusionEntry::mapList(self::items($response->json()));
        $complete = null;
        if ($withDetails) {
            $header = $response->getHeader("x-oxisms-details");
            // No header on an empty list ("204 No Content"): nothing is missing
            $complete = is_null($header) ? count($entries) === 0 : trim($header) === "1";
        }
        return new ExclusionList($entries, $complete);
    }

    /**
     * The API sends a bare list; a {"query": ..., "data": [...]} envelope is also read, in case it is ever used.
     */
    private static function items(mixed $result): mixed
    {
        return ($result instanceof stdClass && isset($result->data)) ? $result->data : $result;
    }

    /**
     * Add or remove phone numbers. The numbers are sent in the JSON body (never in the URL:
     * they are personal data and URLs end up in server logs).
     *
     * @param string $verb "POST" to add, "DELETE" to remove.
     * @param array<mixed>|string $phoneNumbers
     * @throws OxiSmsException
     */
    protected function update(string $verb, string $route, array|string $phoneNumbers): ListUpdateResult
    {
        $numbers = self::phoneNumberList($phoneNumbers);
        if (count($numbers) === 0) {
            throw new OxiSmsException("Invalid phone number list.", 400);
        }
        $result = $this->callJson($verb, $route, ["PhoneNumbers" => $numbers])->json();
        return ListUpdateResult::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

}
