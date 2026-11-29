<?php

namespace Oxemis\OxiSms\Components;

use Oxemis\OxiSms\Objects\User;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;
use stdClass;

/**
 * Your OxiSMS account. Reached with $client->userAPI.
 * API route: https://api.oxisms.com/doc/#/user
 */
class UserAPI extends Component
{

    public function __construct(OxiSmsClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Get information about your account: company name, remaining credits and their last day of
     * validity, rates per destination (GET /user).
     *
     * @return User             Current user information.
     * @throws OxiSmsException  Code 401 if your API login or password is wrong.
     */
    public function getUser(): object
    {
        $o = $this->request("GET", "/user");
        return User::mapFromStdClass($o instanceof stdClass ? $o : new stdClass());
    }

}
