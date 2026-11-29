<?php

namespace Oxemis\OxiSms\Objects;

/**
 * A short URL, as returned by GET /shortenurl (https://api.oxisms.com/doc/#/send/get_shortenurl).
 */
class ShortenedUrl extends ApiObject
{

    private string $originalUrl = "";
    private string $shortenedUrl = "";
    private string $shortenedUrlSMS = "";

    /** The URL you wanted to shorten. */
    public function getOriginalUrl(): string
    {
        return $this->originalUrl;
    }

    protected function setOriginalUrl(mixed $value): void
    {
        $this->originalUrl = self::toStr($value);
    }

    /** The short URL, with "https://" (e.g. "https://ssms.fr/l/2j5u6n"). */
    public function getShortenedUrl(): string
    {
        return $this->shortenedUrl;
    }

    protected function setShortenedUrl(mixed $value): void
    {
        $this->shortenedUrl = self::toStr($value);
    }

    /**
     * The short URL to put in your message, without "https://" (e.g. "ssms.fr/l/2j5u6n"):
     * phones recognize it as a link and it saves 8 characters.
     */
    public function getShortenedUrlSMS(): string
    {
        return $this->shortenedUrlSMS;
    }

    protected function setShortenedUrlSMS(mixed $value): void
    {
        $this->shortenedUrlSMS = self::toStr($value);
    }

}
