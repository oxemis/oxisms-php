<?php

namespace Oxemis\OxiSms\Components;

use Oxemis\OxiSms\Objects\ExclusionList;
use Oxemis\OxiSms\Objects\ListUpdateResult;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;

/**
 * Your bounce list: the invalid phone numbers, detected after failed deliveries or added by you.
 * These numbers are automatically removed from your sendings (see SendingRecipient::FILTERED_BOUNCED).
 *
 * Reached with $client->bouncesAPI. API routes: https://api.oxisms.com/doc/#/bouncelist
 */
class BouncesAPI extends ExclusionListAPI
{

    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Phone numbers of your bounce list (GET /bouncelist).
     *
     * @param int $lastId       (Optional) Get only the numbers added after this ID (-1: the whole list).
     * @return array<int, string>|null  The phone numbers (international MSISDN format), indexed by their ID,
     *                                  or null if the list is empty.
     * @throws OxiSmsException
     */
    public function getBouncedPhoneNumbers(int $lastId = -1): ?array
    {
        return $this->fetchPhoneNumbers("/bouncelist", $lastId);
    }

    /**
     * Entries of your bounce list, with the date each number was added and its origin
     * (GET /bouncelist?details=1).
     *
     * @param int $lastId       (Optional) Get only the entries added after this ID (-1: the whole list).
     * @param bool $withDetails (Optional) false to skip the date and origin (faster on a long list).
     * @return ExclusionList    Entries (ExclusionEntry, origin ExclusionEntry::SOURCE_DETECTED or SOURCE_MANUAL);
     *                          empty if the list is empty.
     * @throws OxiSmsException
     */
    public function getBouncelistEntries(int $lastId = -1, bool $withDetails = true): ExclusionList
    {
        return $this->fetchEntries("/bouncelist", $lastId, $withDetails);
    }

    /**
     * Add phone numbers to your bounce list (POST /bouncelist).
     *
     * @param string $phoneNumber   The phone number you want to add (you can add multiple numbers separated by ';').
     * @return bool                 true if every number has been added (see addToBouncelist() for the details).
     * @throws OxiSmsException      If no number is valid (code 400), or on any other error.
     */
    public function addPhoneNumberToBouncelist(string $phoneNumber): bool
    {
        return $this->addToBouncelist($phoneNumber)->isSuccess();
    }

    /**
     * Add phone numbers to your bounce list (POST /bouncelist) and tell which ones were refused.
     *
     * @param array<string>|string $phoneNumbers A list of numbers, or numbers separated by ';'.
     * @return ListUpdateResult    Numbers added (getOK()) and refused (getErrors()).
     * @throws OxiSmsException     If no number is valid (code 400), or on any other error.
     */
    public function addToBouncelist(array|string $phoneNumbers): ListUpdateResult
    {
        return $this->update("POST", "/bouncelist", $phoneNumbers);
    }

    /**
     * Remove phone numbers from your bounce list (DELETE /bouncelist).
     *
     * @param string $phoneNumber   The phone number you want to remove (you can give multiple numbers separated by ';').
     * @return bool                 true if every number has been removed (see removeFromBouncelist() for the details).
     * @throws OxiSmsException
     */
    public function deletePhoneNumberInBouncelist(string $phoneNumber): bool
    {
        return $this->removeFromBouncelist($phoneNumber)->isSuccess();
    }

    /**
     * Remove phone numbers from your bounce list (DELETE /bouncelist) and tell which ones were refused.
     *
     * @param array<string>|string $phoneNumbers A list of numbers, or numbers separated by ';'.
     * @return ListUpdateResult    Numbers removed (getOK()) and refused (getErrors()).
     * @throws OxiSmsException
     */
    public function removeFromBouncelist(array|string $phoneNumbers): ListUpdateResult
    {
        return $this->update("DELETE", "/bouncelist", $phoneNumbers);
    }

    /**
     * @deprecated 1.1.0 Misnamed (it removes phone numbers, not emails): use deletePhoneNumberInBouncelist().
     *
     * @param string $phoneNumber   The phone number you want to remove (multiple numbers separated by ';').
     * @return bool                 true if every number has been removed.
     * @throws OxiSmsException
     */
    public function deleteEmailInBouncelist(string $phoneNumber): bool
    {
        return $this->deletePhoneNumberInBouncelist($phoneNumber);
    }

}
