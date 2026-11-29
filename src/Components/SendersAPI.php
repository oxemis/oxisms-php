<?php

namespace Oxemis\OxiSms\Components;

use Oxemis\OxiSms\Objects\ListUpdateResult;
use Oxemis\OxiSms\Objects\Senders;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;
use stdClass;

/**
 * Your custom senders (the name displayed instead of a short code, see Message::setSender()).
 *
 * An alphanumeric sender must be added here, then validated by our team, before it can be used:
 * until then it stays "pending". Reached with $client->sendersAPI.
 * API routes: https://api.oxisms.com/doc/#/senders
 */
class SendersAPI extends Component
{

    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * All your senders, by status: validated, pending, blocked (GET /senders).
     *
     * @return Senders
     * @throws OxiSmsException
     */
    public function getSenders(): Senders
    {
        $result = $this->call("GET", "/senders")->json();
        return Senders::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

    /**
     * Senders validated by our team, that you can use with Message::setSender() (GET /senders).
     *
     * @return list<string>
     * @throws OxiSmsException
     */
    public function getValidatedSenders(): array
    {
        return $this->getSenders()->getValidated();
    }

    /**
     * Senders waiting for the validation of our team (GET /senders).
     *
     * @return list<string>
     * @throws OxiSmsException
     */
    public function getPendingSenders(): array
    {
        return $this->getSenders()->getPending();
    }

    /**
     * Senders refused by our team (GET /senders). Contact the support to know why.
     *
     * @return list<string>
     * @throws OxiSmsException
     */
    public function getBlockedSenders(): array
    {
        return $this->getSenders()->getBlocked();
    }

    /**
     * Add a sender (POST /senders). It may need to be validated by our team: until then it is pending.
     *
     * @param string $sender Up to 11 characters, letters and digits only (no space, no accent).
     * @return bool          true if the sender has been added (see addSenderWithDetails() for the reason of a refusal).
     * @throws OxiSmsException
     */
    public function addSender(string $sender): bool
    {
        return $this->addSenderWithDetails($sender)->isSuccess();
    }

    /**
     * Add a sender (POST /senders) and tell why it was refused, if so.
     * A refused sender is not an exception: the API answers "200 OK" with the reason in getErrors().
     *
     * @param string $sender Up to 11 characters, letters and digits only (no space, no accent).
     * @return ListUpdateResult  Added sender (getOK()) or refused one with its reason (getErrors()).
     * @throws OxiSmsException
     */
    public function addSenderWithDetails(string $sender): ListUpdateResult
    {
        return $this->update("POST", $sender);
    }

    /**
     * Remove a sender (DELETE /senders).
     *
     * @param string $sender The sender to remove.
     * @return bool          true if the sender has been removed.
     * @throws OxiSmsException
     */
    public function deleteSender(string $sender): bool
    {
        return $this->deleteSenderWithDetails($sender)->isSuccess();
    }

    /**
     * Remove a sender (DELETE /senders) and tell why it was refused, if so.
     *
     * @param string $sender The sender to remove.
     * @return ListUpdateResult
     * @throws OxiSmsException
     */
    public function deleteSenderWithDetails(string $sender): ListUpdateResult
    {
        return $this->update("DELETE", $sender);
    }

    /**
     * @throws OxiSmsException
     */
    private function update(string $verb, string $sender): ListUpdateResult
    {
        $result = $this->call($verb, "/senders", ["sender" => $sender])->json();
        return ListUpdateResult::mapFromStdClass($result instanceof stdClass ? $result : new stdClass());
    }

}
