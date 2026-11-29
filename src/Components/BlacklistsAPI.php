<?php

namespace Oxemis\OxiSms\Components;

use Oxemis\OxiSms\Objects\ExclusionList;
use Oxemis\OxiSms\Objects\ListUpdateResult;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;

/**
 * Your unsubscribe list: the recipients who asked to receive no more SMS from you (answer "STOP",
 * unsubscribe link), plus the numbers you added yourself. These numbers are automatically removed
 * from your sendings (see SendingRecipient::FILTERED_UNSUBSCRIBED).
 *
 * Reached with $client->blacklistsAPI (historical name). API routes: https://api.oxisms.com/doc/#/blacklist
 */
class BlacklistsAPI extends ExclusionListAPI
{

    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Phone numbers of your unsubscribe list (GET /blacklist).
     *
     * @param int $lastId           (Optional) Get only the numbers added after this ID (-1: the whole list).
     * @return array<int, string>|null  The phone numbers (international MSISDN format), indexed by their ID,
     *                                  or null if the list is empty.
     * @throws OxiSmsException
     */
    public function getBlacklistedPhoneNumbers(int $lastId = -1): ?array
    {
        return $this->fetchPhoneNumbers("/blacklist", $lastId);
    }

    /**
     * Entries of your unsubscribe list, with the date each number was added and its origin
     * (GET /blacklist?details=1).
     *
     * @param int $lastId       (Optional) Get only the entries added after this ID (-1: the whole list).
     * @param bool $withDetails (Optional) false to skip the date and origin (faster on a long list).
     * @return ExclusionList    Entries (ExclusionEntry, origin ExclusionEntry::SOURCE_SMS or SOURCE_MANUAL);
     *                          empty if the list is empty.
     * @throws OxiSmsException
     */
    public function getBlacklistEntries(int $lastId = -1, bool $withDetails = true): ExclusionList
    {
        return $this->fetchEntries("/blacklist", $lastId, $withDetails);
    }

    /**
     * Add phone numbers to your unsubscribe list (POST /blacklist).
     *
     * @param string $phoneNumber   Phone number to add (you can add multiple numbers separated by ';').
     * @return bool                 true if every number has been added (see addToBlacklist() for the details).
     * @throws OxiSmsException      If no number is valid (code 400), or on any other error.
     */
    public function addPhoneNumberToBlacklist(string $phoneNumber): bool
    {
        return $this->addToBlacklist($phoneNumber)->isSuccess();
    }

    /**
     * Add phone numbers to your unsubscribe list (POST /blacklist) and tell which ones were refused.
     *
     * @param array<string>|string $phoneNumbers A list of numbers, or numbers separated by ';'.
     * @return ListUpdateResult    Numbers added (getOK()) and refused (getErrors()).
     * @throws OxiSmsException     If no number is valid (code 400), or on any other error.
     */
    public function addToBlacklist(array|string $phoneNumbers): ListUpdateResult
    {
        return $this->update("POST", "/blacklist", $phoneNumbers);
    }

    /**
     * Remove phone numbers from your unsubscribe list (DELETE /blacklist).
     *
     * @param string $phoneNumber   The phone number you want to remove (you can give multiple numbers separated by ';').
     * @return bool                 true if every number has been removed (see removeFromBlacklist() for the details).
     * @throws OxiSmsException
     */
    public function deletePhoneNumberInBlacklist(string $phoneNumber): bool
    {
        return $this->removeFromBlacklist($phoneNumber)->isSuccess();
    }

    /**
     * Remove phone numbers from your unsubscribe list (DELETE /blacklist) and tell which ones were refused.
     *
     * @param array<string>|string $phoneNumbers A list of numbers, or numbers separated by ';'.
     * @return ListUpdateResult    Numbers removed (getOK()) and refused (getErrors()).
     * @throws OxiSmsException
     */
    public function removeFromBlacklist(array|string $phoneNumbers): ListUpdateResult
    {
        return $this->update("DELETE", "/blacklist", $phoneNumbers);
    }

}
