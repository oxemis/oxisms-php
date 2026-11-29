<?php

namespace Oxemis\OxiSms\Objects;

use DateTime;
use DateTimeInterface;
use Exception;
use JsonSerializable;

/**
 * A message to send, with its recipients and options (JSON body of POST /send and POST /cost,
 * see https://api.oxisms.com/doc/#/send/post_send).
 *
 * All setters return the message, so that calls can be chained.
 */
class Message implements JsonSerializable
{

    /** Let OxiSMS choose, for each recipient, the cheapest encoding able to carry the text (default). */
    public const ENCODING_AUTO = "auto";

    /** GSM 03.38 alphabet: 160 characters per SMS (153 per part for long messages). */
    public const ENCODING_GSM = "gsm";

    /** Unicode (emojis, all accents...): 70 characters per SMS (67 per part for long messages). */
    public const ENCODING_UNICODE = "unicode";

    /** Marketing messages (default): postponed outside the hours allowed by the law. */
    public const STRATEGY_COMMERCIAL = "commercial";

    /** Notifications (password reset, two-factor code...): sent at once, at any time. */
    public const STRATEGY_NOTIFICATION = "notification";

    /** @var array<Recipient> List of recipients */
    private array $recipients = array();

    /** @var bool Allows duplicates in recipients list */
    private bool $allowDuplicates = false;

    /** @var string Campaign name allows you to group sendings */
    private string $campaignName = "";

    /** @var DateTime|null The date and time you wish to send messages (if null: send immediately) */
    private ?DateTime $scheduledDateTime = null;

    /** @var string|null Custom sender (see setSender()) */
    private ?string $sender = null;

    /** @var string Encoding of the message (see setEncoding()) */
    private string $encoding = self::ENCODING_AUTO;

    /** @var string Strategy of the message (see setStrategy()) */
    private string $strategy = self::STRATEGY_COMMERCIAL;

    /** @var bool Vocalization on french landlines */
    private bool $vocalization = false;

    /** @var int|null The maximum credit you want to spend to send */
    private ?int $maxCreditsPerSending = null;

    /** @var bool Allow your recipients to reply */
    private bool $allowReply = false;

    /** @var string The message you want to send */
    private string $message = "";

    /**
     * Return the text of the message.
     *
     * @return string
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * Set the text of the message (UTF-8).
     *
     * Every "{{Name}}" is replaced by the meta data "Name" of each recipient (see Recipient::setMetaData()).
     * The sending is refused (OxiSmsException with reason "UNKNOWN_MERGE_FIELDS") if a merge field
     * is missing for some recipients.
     *
     * @param string $message
     * @return $this
     */
    public function setMessage(string $message): Message
    {
        $this->message = $message;
        return $this;
    }

    /**
     * Get the custom sender of the SMS (null: a short code is used).
     *
     * @return null|string
     */
    public function getSender(): ?string
    {
        return $this->sender;
    }

    /**
     * Set the name displayed as sender of the SMS. If not provided, a short code (like 36111) is used.
     *
     * Accepted values:
     * - an alphanumeric sender: 3 to 11 characters (letters A-Z, digits and spaces), with at least one letter.
     *   It MUST first be added to your senders and validated (see OxiSmsClient::$sendersAPI);
     * - a numeric sender: 3 to 15 digits (an optional leading "+" is accepted).
     *
     * Be careful: some networks don't accept a custom sender (a short code is then used), and with
     * the "commercial" strategy an unsubscribe mention is added to your message ("STOP au 36111" for
     * example), which makes it longer. A custom sender can't be used with setAllowReply(true).
     *
     * @param null|string $sender
     * @return $this
     */
    public function setSender(?string $sender): Message
    {
        $this->sender = $sender;
        return $this;
    }

    /**
     * Get the list of recipients (as an array of "Recipient"s objects).
     *
     * @return Recipient[]
     */
    public function getRecipients(): array
    {
        return $this->recipients;
    }

    /**
     * Use this array of "Recipient"s objects as recipients.
     *
     * @param Recipient[] $recipients
     * @return $this
     */
    public function setRecipients(array $recipients): Message
    {
        $this->recipients = $recipients;
        return $this;
    }

    /**
     * Add this "Recipient" object as a recipient.
     *
     * @param Recipient $recipient
     * @return $this
     */
    public function addRecipient(Recipient $recipient): Message
    {
        $this->recipients[] = $recipient;
        return $this;
    }

    /**
     * Add this phone number as a recipient of the message.
     *
     * Use the international format ("+33601020304" or "33601020304"); a national French
     * number ("0601020304") is also accepted. Spaces, dots and "+" are removed by the API.
     *
     * @param string $phoneNumber
     * @return $this
     */
    public function addRecipientPhoneNumber(string $phoneNumber): Message
    {
        $r = new Recipient();
        $r->setPhoneNumber($phoneNumber);
        $this->recipients[] = $r;
        return $this;
    }

    /**
     * Are duplicates allowed in the message ?
     *
     * @return bool
     */
    public function isAllowDuplicates(): bool
    {
        return $this->allowDuplicates;
    }

    /**
     * Set it to true to allow the same phone number more than once.
     * If false (default), a sending with duplicates is refused (OxiSmsException, code 403).
     *
     * @param bool $allowDuplicates
     * @return $this
     */
    public function setAllowDuplicates(bool $allowDuplicates): Message
    {
        $this->allowDuplicates = $allowDuplicates;
        return $this;
    }

    /**
     * Get the campaign name.
     *
     * @return string
     */
    public function getCampaignName(): string
    {
        return $this->campaignName;
    }

    /**
     * Set the campaign name. It groups your sendings in your history and statistics,
     * and is never shown to your recipients.
     *
     * @param string $campaignName
     * @return $this
     */
    public function setCampaignName(string $campaignName): Message
    {
        $this->campaignName = $campaignName;
        return $this;
    }

    /**
     * Get the scheduled date and time (null: sent immediately).
     *
     * @return DateTime|null
     */
    public function getScheduledDateTime(): ?DateTime
    {
        return $this->scheduledDateTime;
    }

    /**
     * Set the date and time to send the message (null: send immediately).
     * This date must be at least 5 minutes away and must not exceed 90 days.
     * Scheduled sendings can be listed and cancelled with SendAPI::getScheduled() and deleteScheduled().
     *
     * @param DateTimeInterface|null $scheduledDateTime
     * @return $this
     */
    public function setScheduledDateTime(?DateTimeInterface $scheduledDateTime): Message
    {
        $this->scheduledDateTime = (is_null($scheduledDateTime) || $scheduledDateTime instanceof DateTime)
            ? $scheduledDateTime
            : DateTime::createFromInterface($scheduledDateTime);
        return $this;
    }

    /**
     * Get the message encoding (one of the ENCODING_* constants).
     *
     * @return string
     */
    public function getEncoding(): string
    {
        return $this->encoding;
    }

    /**
     * Set the encoding of the message:
     * - ENCODING_AUTO (default): OxiSMS uses GSM when the text allows it, Unicode otherwise;
     * - ENCODING_GSM: GSM 03.38 alphabet only (characters outside it are replaced or lost);
     * - ENCODING_UNICODE: always Unicode (fewer characters per SMS, so a higher cost).
     *
     * Please read the impact of the encoding on the cost: https://faq.oxemis.com/en/faq/oxisms/what-is-encoding/
     *
     * @param string $encoding Can be ENCODING_AUTO, ENCODING_GSM or ENCODING_UNICODE.
     * @return $this
     * @throws Exception If the encoding is not one of the three values.
     */
    public function setEncoding(string $encoding): Message
    {
        $encoding = strtolower($encoding);
        if (($encoding != self::ENCODING_AUTO) && ($encoding != self::ENCODING_GSM) && ($encoding != self::ENCODING_UNICODE)) {
            throw new Exception("Invalid encoding (must be ENCODING_AUTO, ENCODING_GSM or ENCODING_UNICODE");
        }
        $this->encoding = $encoding;
        return $this;
    }

    /**
     * Get the strategy of the message. Can be STRATEGY_COMMERCIAL or STRATEGY_NOTIFICATION.
     *
     * @return string
     */
    public function getStrategy(): string
    {
        return $this->strategy;
    }

    /**
     * Set the strategy of the message:
     * - STRATEGY_COMMERCIAL (default): for all commercial communications, i.e. messages that promote
     *   your activities or events (even free ones). As required by the law, they are not sent after
     *   9:00 p.m., before 8:00 a.m., on Sundays and on public holidays: they are not rejected but
     *   automatically postponed to the next allowed period (in the time zone of the recipient).
     * - STRATEGY_NOTIFICATION: for all other messages (password reset, two-factor authentication...).
     *
     * Sending marketing messages with the notification strategy will probably get your account locked.
     *
     * @param string $strategy STRATEGY_COMMERCIAL or STRATEGY_NOTIFICATION.
     * @return $this
     * @throws Exception If the strategy is not one of the two values.
     */
    public function setStrategy(string $strategy): Message
    {
        $strategy = strtolower($strategy);
        if (($strategy != self::STRATEGY_NOTIFICATION) && ($strategy != self::STRATEGY_COMMERCIAL)) {
            throw new Exception("Invalid strategy (must be STRATEGY_NOTIFICATION or STRATEGY_COMMERCIAL");
        }
        $this->strategy = $strategy;
        return $this;
    }

    /**
     * Get if the vocalization is enabled on the message.
     *
     * @return bool
     */
    public function isVocalization(): bool
    {
        return $this->vocalization;
    }

    /**
     * Set if the vocalization is enabled: when the SMS is received by a French landline,
     * it is read to your recipient. Only available for French recipients.
     *
     * @param bool $vocalization
     * @return $this
     */
    public function setVocalization(bool $vocalization): Message
    {
        $this->vocalization = $vocalization;
        return $this;
    }

    /**
     * Return the max number of credits set for the message (null if no limit)
     *
     * @return int|null
     */
    public function getMaxCreditsPerSending(): ?int
    {
        return $this->maxCreditsPerSending;
    }

    /**
     * Set the maximum number of credits you accept to spend for this sending (null: no limit).
     * If the sending would cost more, it is refused (OxiSmsException, code 406).
     *
     * @param int|null $maxCreditsPerSending
     * @return $this
     */
    public function setMaxCreditsPerSending(?int $maxCreditsPerSending): Message
    {
        $this->maxCreditsPerSending = $maxCreditsPerSending;
        return $this;
    }

    /**
     * Are replies allowed ?
     *
     * @return bool
     */
    public function isAllowReply(): bool
    {
        return $this->allowReply;
    }

    /**
     * Allow your recipients to reply to the message. Their replies can then be read with
     * TrackingAPI::getRepliesForSending() and the other getReplies* methods.
     *
     * The reply mode can't be used with a custom sender: the sending is refused (code 400)
     * if setSender() was also given a value.
     *
     * @param bool $allowReply
     * @return $this
     */
    public function setAllowReply(bool $allowReply): Message
    {
        $this->allowReply = $allowReply;
        return $this;
    }

    /**
     * Function used to serialize object
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {

        $json = array();
        $options = array();

        if (!empty($this->campaignName)) {
            $options["CampaignName"] = $this->campaignName;
        }

        if (!is_null($this->scheduledDateTime)) {
            $options["ScheduledDateTime"] = $this->scheduledDateTime->format(DateTimeInterface::RFC3339);
        }

        if (!is_null($this->maxCreditsPerSending)) {
            $options["MaxCreditsPerSending"] = $this->maxCreditsPerSending;
        }

        $options["Encoding"] = $this->encoding;
        $options["Strategy"] = $this->strategy;
        $options["Vocalization"] = $this->vocalization;
        $options["AllowDuplicates"] = $this->allowDuplicates;
        $json["Options"] = $options;

        $json["Message"] = [
            "Sender" => $this->getSender(),
            "Text" => $this->getMessage()
        ];
        if ($this->allowReply) {
            $json["Message"]["AllowReply"] = true;
        }

        // Recipients : a new array for each one (the meta data of a recipient must never
        // be given to the next one)
        $json["Recipients"] = array();
        foreach ($this->recipients as $recipient) {
            $r = ["PhoneNumber" => $recipient->getPhoneNumber()];
            if (!empty($recipient->getMetaData())) {
                $r["MetaData"] = $recipient->getMetaData();
            }
            $json["Recipients"][] = $r;
        }

        return $json;

    }
}
