<?php

namespace Oxemis\OxiSms\Objects;

/**
 * A recipient of a Message: a phone number and, optionally, meta data for the merge fields.
 */
class Recipient
{

    /** @var string Recipient phone number. */
    private string $phoneNumber = "";

    /** @var array<mixed>|null (Optional) Meta Data of the recipient (used for mapping). */
    private ?array $metaData = null;

    /**
     * @param string $phoneNumber (Optional) Phone number of the recipient (see setPhoneNumber()).
     * @param array<mixed>|null $metaData (Optional) Meta data of the recipient (see setMetaData()).
     */
    public function __construct(string $phoneNumber = "", ?array $metaData = null)
    {
        $this->phoneNumber = $phoneNumber;
        $this->metaData = $metaData;
    }

    /**
     * Get the phone number of the recipient.
     *
     * @return string
     */
    public function getPhoneNumber(): string
    {
        return $this->phoneNumber;
    }

    /**
     * Set the phone number of the recipient.
     * You should use the international MSISDN format (33601020304 or +33601020304) but you can also use
     * the national number if this number is a French Number (0601020304).
     * The number is "cleaned" from special chars (like "." ou "+") by the API.
     *
     * @param string $phoneNumber
     * @return void
     */
    public function setPhoneNumber(string $phoneNumber): void
    {
        $this->phoneNumber = $phoneNumber;
    }

    /**
     * Get the meta data associated with the recipient.
     *
     * @return array<mixed>|null
     */
    public function getMetaData(): ?array
    {
        return $this->metaData;
    }

    /**
     * Set the meta data: optional and additional information about the recipient,
     * used to customize the message. For example, with the meta data ["CustomerName" => "Joe"],
     * "{{CustomerName}}" in the message becomes "Joe" for this recipient.
     *
     * @param array<mixed>|null $metaData
     * @return void
     */
    public function setMetaData(?array $metaData): void
    {
        $this->metaData = $metaData;
    }

}
