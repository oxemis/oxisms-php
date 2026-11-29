<?php

namespace Oxemis\OxiSms\Components;

use JsonException;
use Oxemis\OxiSms\Objects\Message;
use Oxemis\OxiSms\Objects\ScheduledSending;
use Oxemis\OxiSms\Objects\Sending;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;
use stdClass;

/**
 * Send SMS, now or later, compute their cost, list and cancel scheduled sendings.
 * Reached with $client->sendAPI. API routes: https://api.oxisms.com/doc/#/send
 */
class SendAPI extends Component
{

    /**
     * @param OxiSmsClient $apiClient
     */
    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Send a message to its recipients (POST /send).
     *
     * Recipients of your unsubscribe and bounce lists, and those whose destination is not covered,
     * are removed (Sending::getFilteredRecipients()); invalid numbers too (getInvalidRecipients()).
     * If no valid recipient is left, nothing is sent and getSendingId() is an empty string.
     *
     * @param Message $message  The Message you want to send.
     * @return Sending          Information about the sending: SendingId (to follow it with trackingAPI),
     *                          TotalCost, and the OK / Filtered / Invalid recipients.
     * @throws OxiSmsException  The sending is refused, with the reason in the message: code 406 (not
     *                          enough credits, MaxCreditsPerSending exceeded, forbidden content...),
     *                          403 (duplicates), 400 (invalid content; reason "UNKNOWN_MERGE_FIELDS" when
     *                          merge fields are missing, see getDetails()).
     */
    public function send(Message $message): Sending
    {
        return $this->sendJSON(self::encodeMessage($message));
    }

    /**
     * Send a message given as JSON (POST /send).
     *
     * @param string $JSONMessage   The JSON representation of the message you want to send (see https://api.oxisms.com/doc/#/send/post_send)
     * @return Sending              Information about the sending (see send()).
     * @throws OxiSmsException
     */
    public function sendJSON(string $JSONMessage): Sending
    {
        $result = $this->request("POST", "/send", null, $JSONMessage);
        return Sending::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

    /**
     * Compute the cost of a message without sending it (POST /cost). No credit is used.
     *
     * The cost is given even if it exceeds your credits: see Sending::isInsufficientCredits() and
     * getCredits(). The other checks of send() apply (duplicates, scheduled date, merge fields...).
     * The MaxCreditsPerSending option of the message is ignored here.
     *
     * @param Message $message      The Message you want to send.
     * @return Sending              TotalCost, Credits, InsufficientCredits and the recipients
     *                              (no SendingId and no Token: nothing is sent).
     * @throws OxiSmsException
     */
    public function getCostOfMessage(Message $message): Sending
    {
        // We don't care about this property when talking about cost
        $oldSetMaxCredits = $message->getMaxCreditsPerSending();
        $message->setMaxCreditsPerSending(null);

        try {
            $json = self::encodeMessage($message);
        } finally {
            // Restore the property
            $message->setMaxCreditsPerSending($oldSetMaxCredits);
        }

        return $this->getCostOfMessageJSON($json);
    }

    /**
     * Compute the cost of a message given as JSON, without sending it (POST /cost).
     *
     * @param string $JSONMessage   The JSON representation of the message (see https://api.oxisms.com/doc/#/send/post_cost)
     * @return Sending              Information about the cost (see getCostOfMessage()).
     * @throws OxiSmsException
     */
    public function getCostOfMessageJSON(string $JSONMessage): Sending
    {
        $result = $this->request("POST", "/cost", null, $JSONMessage);
        return Sending::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

    /**
     * List your sendings scheduled for later (GET /scheduled).
     *
     * @return array<ScheduledSending>|null           List of scheduled sendings, null if there is none.
     * @throws OxiSmsException
     */
    public function getScheduled(): ?array
    {
        $sendings = $this->request("GET", "/scheduled");
        if (!is_array($sendings)) {
            return null;
        }
        return ScheduledSending::mapList($sendings);
    }

    /**
     * Cancel a scheduled sending (DELETE /scheduled). Its credits are given back.
     *
     * @param string $sendingID The ID of the sending you want to cancel (ScheduledSending::getSendingId()).
     * @return bool             true if the sending has been cancelled.
     * @throws OxiSmsException  Code 404 if the sending is unknown or no longer scheduled.
     */
    public function deleteScheduled(string $sendingID): bool
    {
        $response = $this->call("DELETE", "/scheduled", ["sendingid" => $sendingID]);
        $result = $response->json();
        if ($result instanceof stdClass && isset($result->Code) && is_numeric($result->Code)) {
            return ((int)$result->Code == 200);
        }
        return $response->getStatusCode() == 200;
    }

    /**
     * @throws OxiSmsException
     */
    private static function encodeMessage(Message $message): string
    {
        try {
            return json_encode($message, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new OxiSmsException("Unable to encode the message as JSON (is the text valid UTF-8?): " . $e->getMessage(), 0, $e);
        }
    }

}
