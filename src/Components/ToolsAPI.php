<?php

namespace Oxemis\OxiSms\Components;

use Oxemis\OxiSms\Objects\PhoneNumberInfo;
use Oxemis\OxiSms\Objects\ShortenedUrl;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;
use stdClass;

/**
 * Tools: phone number analysis, URL shortener, health check of the API. Reached with $client->toolsAPI.
 * API routes: https://api.oxisms.com/doc/#/tools
 */
class ToolsAPI extends Component
{

    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * True if the API answers (GET /health, no authentication needed).
     * Only tells that the API is up: use UserAPI::getUser() to check your credentials.
     *
     * @return bool
     * @throws OxiSmsException On a network error or if the API answers with an error.
     */
    public function isApiHealthy(): bool
    {
        return trim($this->call("GET", "/health")->getBody()) === "OK";
    }

    /**
     * Analyse phone numbers: international and national formats, country, mobile or not
     * (GET /tools/msisdn). Only the format is checked, not the existence of the number.
     *
     * @param array<string>|string $phoneNumbers A list of numbers, or numbers separated by ';'.
     * @param string $countryCode  ISO code of the country the numbers are called from (default "FR"):
     *                             numbers in national format are read as numbers of that country.
     * @return list<PhoneNumberInfo> One item per number, in the same order.
     * @throws OxiSmsException
     */
    public function getPhoneNumbersInfo(array|string $phoneNumbers, string $countryCode = "FR"): array
    {
        $numbers = self::phoneNumberList($phoneNumbers);
        if (count($numbers) === 0) {
            return [];
        }
        // GET only: the numbers can only be given in the URL for this route
        $result = $this->call("GET", "/tools/msisdn", ["phonenumbers" => implode(";", $numbers), "countrycode" => $countryCode]);
        return PhoneNumberInfo::mapList($result->json());
    }

    /**
     * Analyse one phone number (GET /tools/msisdn).
     *
     * @param string $phoneNumber
     * @param string $countryCode ISO code of the country the number is called from (default "FR").
     * @return PhoneNumberInfo|null
     * @throws OxiSmsException
     */
    public function getPhoneNumberInfo(string $phoneNumber, string $countryCode = "FR"): ?PhoneNumberInfo
    {
        return $this->getPhoneNumbersInfo([$phoneNumber], $countryCode)[0] ?? null;
    }

    /**
     * Get a short URL (up to 17 characters) for a long one (GET /shortenurl). It also makes safe some
     * URLs refused by mobile operators (other URL shorteners for example).
     *
     * @param string $url The URL you want to shorten.
     * @return ShortenedUrl Use getShortenedUrlSMS() in your message.
     * @throws OxiSmsException
     */
    public function shortenUrl(string $url): ShortenedUrl
    {
        $result = $this->call("GET", "/shortenurl", ["url" => $url])->json();
        if (is_array($result)) {
            // The documentation describes a list: read its first item if the API ever sends one
            $result = $result[0] ?? null;
        }
        return ShortenedUrl::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

}
