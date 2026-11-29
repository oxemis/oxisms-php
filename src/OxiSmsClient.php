<?php

namespace Oxemis\OxiSms;

use Oxemis\OxiSms\Components\BlacklistsAPI;
use Oxemis\OxiSms\Components\BouncesAPI;
use Oxemis\OxiSms\Components\HistoryAPI;
use Oxemis\OxiSms\Components\SendAPI;
use Oxemis\OxiSms\Components\SendersAPI;
use Oxemis\OxiSms\Components\ToolsAPI;
use Oxemis\OxiSms\Components\TrackingAPI;
use Oxemis\OxiSms\Components\UserAPI;
use Oxemis\OxiSms\Http\Transport;

/**
 * API Client for OxiSMS (https://api.oxisms.com/doc/).
 *
 * Each feature of the API is reached through a public property:
 *
 * - userAPI       : your account (company name, credits, rates)
 * - sendAPI       : send SMS now or later, compute their cost, list and cancel scheduled sendings
 * - sendersAPI    : your custom senders (list, add, remove)
 * - trackingAPI   : delivery status of your messages, replies of your recipients, statistics
 * - historyAPI    : the sendings made on your account
 * - blacklistsAPI : your unsubscribe list (recipients who asked to receive no more SMS)
 * - bouncesAPI    : your bounce list (invalid phone numbers)
 * - toolsAPI      : phone number analysis, URL shortener, API health check
 */
class OxiSmsClient
{

    private string $auth;
    private string $userAgent;
    private string $baseURL;
    private Transport $transport;
    public UserAPI $userAPI;
    public SendAPI $sendAPI;
    public SendersAPI $sendersAPI;
    public TrackingAPI $trackingAPI;
    public HistoryAPI $historyAPI;
    public BlacklistsAPI $blacklistsAPI;
    public BouncesAPI $bouncesAPI;
    public ToolsAPI $toolsAPI;

    /**
     * @param string $apiLogin    Your API login (create API keys in https://account.oxemis.com).
     * @param string $apiPassword Your API password.
     * @param array{
     *     base_url?: string,
     *     timeout?: int|float,
     *     connect_timeout?: int|float,
     *     max_retries?: int,
     *     user_agent?: string,
     *     handler?: callable|\GuzzleHttp\HandlerStack
     * } $options Optional settings:
     *  - base_url        : URL of the API (default "https://api.oxisms.com");
     *  - timeout         : maximum duration of a request, in seconds (default 30);
     *  - connect_timeout : maximum duration to connect, in seconds (default 10);
     *  - max_retries     : retries when the API answers "429 Too Many Requests", waiting for its
     *                      Retry-After header (default 3, 0 to disable);
     *  - user_agent      : text added at the end of the User-Agent header (e.g. "MyApp/2.0");
     *  - handler         : a Guzzle handler, to simulate the API in your tests (GuzzleHttp\Handler\MockHandler).
     * @throws \InvalidArgumentException If an option is unknown or invalid.
     */
    public function __construct(string $apiLogin, string $apiPassword, array $options = [])
    {

        $this->auth = base64_encode($apiLogin . ":" . $apiPassword);
        $this->userAgent = Configuration::USER_AGENT . PHP_VERSION . '/' . Configuration::WRAPPER_VERSION;
        $suffix = trim($options["user_agent"] ?? "");
        if ($suffix !== "") {
            $this->userAgent .= " " . $suffix;
        }

        $this->transport = new Transport("Basic " . $this->auth, $this->userAgent, $options);
        $this->baseURL = $this->transport->getBaseUrl();

        $this->userAPI = new UserAPI($this);
        $this->sendAPI = new SendAPI($this);
        $this->sendersAPI = new SendersAPI($this);
        $this->trackingAPI = new TrackingAPI($this);
        $this->historyAPI = new HistoryAPI($this);
        $this->blacklistsAPI = new BlacklistsAPI($this);
        $this->bouncesAPI = new BouncesAPI($this);
        $this->toolsAPI = new ToolsAPI($this);

    }

    /**
     * Base64 of "login:password" (the credentials sent in the "Authorization: Basic" header).
     *
     * @return string
     */
    public function getAuth(): string
    {
        return $this->auth;
    }

    /**
     * User-Agent sent with each request.
     *
     * @return string
     */
    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * URL of the API, without trailing slash (e.g. "https://api.oxisms.com").
     *
     * @return string
     */
    public function getBaseURL(): string
    {
        return $this->baseURL;
    }

    /**
     * @internal Shared HTTP client of the components.
     */
    public function getTransport(): Transport
    {
        return $this->transport;
    }

}
