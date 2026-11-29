<?php

declare(strict_types=1);

namespace Oxemis\OxiSms;

class Configuration
{
    public const WRAPPER_VERSION = "1.1.0";
    public const USER_AGENT = 'oxisms-php/';
    public const MAIN_URL = 'api.oxisms.com';

    /** Default timeout of a request, in seconds. */
    public const DEFAULT_TIMEOUT = 30;

    /** Default timeout to establish the connection, in seconds. */
    public const DEFAULT_CONNECT_TIMEOUT = 10;

    /** Default number of retries when the API answers 429 (too many requests). */
    public const DEFAULT_MAX_RETRIES = 3;
}
