<?php

namespace Oxemis\OxiSms\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Oxemis\OxiSms\Components\BlacklistsAPI;
use Oxemis\OxiSms\Components\BouncesAPI;
use Oxemis\OxiSms\Components\HistoryAPI;
use Oxemis\OxiSms\Components\SendAPI;
use Oxemis\OxiSms\Components\SendersAPI;
use Oxemis\OxiSms\Components\ToolsAPI;
use Oxemis\OxiSms\Components\TrackingAPI;
use Oxemis\OxiSms\Components\UserAPI;
use Oxemis\OxiSms\Configuration;
use Oxemis\OxiSms\OxiSmsClient;
use Oxemis\OxiSms\OxiSmsException;

class ClientAndTransportTest extends ApiTestCase
{

    public function testEveryComponentIsReachable(): void
    {
        $client = new OxiSmsClient("login", "password");
        self::assertInstanceOf(UserAPI::class, $client->userAPI);
        self::assertInstanceOf(SendAPI::class, $client->sendAPI);
        self::assertInstanceOf(SendersAPI::class, $client->sendersAPI);
        self::assertInstanceOf(TrackingAPI::class, $client->trackingAPI);
        self::assertInstanceOf(HistoryAPI::class, $client->historyAPI);
        // Announced by the README of 1.0 but never created
        self::assertInstanceOf(BlacklistsAPI::class, $client->blacklistsAPI);
        self::assertInstanceOf(BouncesAPI::class, $client->bouncesAPI);
        self::assertInstanceOf(ToolsAPI::class, $client->toolsAPI);
    }

    public function testLegacyAccessorsAreKept(): void
    {
        $client = new OxiSmsClient("login", "password");
        self::assertSame(base64_encode("login:password"), $client->getAuth());
        self::assertSame("https://api.oxisms.com", $client->getBaseURL());
        self::assertSame("oxisms-php/" . PHP_VERSION . "/" . Configuration::WRAPPER_VERSION, $client->getUserAgent());
        self::assertSame("1.1.0", Configuration::WRAPPER_VERSION);
    }

    public function testComponentBuiltByHandStillWorks(): void
    {
        $client = $this->client([self::json([["Id" => 1, "PhoneNumber" => "33600000001"]])]);
        $api = new BlacklistsAPI($client);
        self::assertSame([1 => "33600000001"], $api->getBlacklistedPhoneNumbers());
    }

    public function testStandardBasicAuthenticationAndHeaders(): void
    {
        $client = $this->client([self::json(["CompanyName" => "ACME"])], ["user_agent" => "MyApp/2.0"]);
        $client->userAPI->getUser();
        $request = $this->request();
        self::assertSame("Basic " . base64_encode("my-login:my-password"), $request->getHeaderLine("Authorization"));
        self::assertStringEndsWith(" MyApp/2.0", $request->getHeaderLine("User-Agent"));
        self::assertStringStartsWith("oxisms-php/", $request->getHeaderLine("User-Agent"));
        self::assertSame("api.oxisms.com", $request->getUri()->getHost());
    }

    public function testBaseUrlOption(): void
    {
        $client = $this->client([self::json(["CompanyName" => "ACME"])], ["base_url" => "http://localhost:8080/"]);
        $client->userAPI->getUser();
        self::assertSame("http://localhost:8080/user", (string)$this->request()->getUri());
        self::assertSame("http://localhost:8080", $client->getBaseURL());
    }

    public function testUnknownOptionIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new OxiSmsClient("login", "password", ["timeout_ms" => 10]);
    }

    public function testRetriesOn429WithRetryAfter(): void
    {
        $client = $this->client([
            new Response(429, ["Retry-After" => "0"]),
            new Response(429, ["Retry-After" => "0"]),
            self::json(["CompanyName" => "ACME"]),
        ]);
        self::assertSame("ACME", $client->userAPI->getUser()->getCompanyName());
        self::assertCount(3, $this->history);
    }

    public function testGivesUpAfterMaxRetries(): void
    {
        $client = $this->client([
            new Response(429, ["Retry-After" => "0"]),
            self::error(429, "Too many requests"),
        ], ["max_retries" => 1]);
        $e = self::catchException(fn() => $client->userAPI->getUser());
        self::assertSame(429, $e->getCode());
        self::assertSame(429, $e->getHttpStatus());
        self::assertCount(2, $this->history);
    }

    public function testDoesNotWaitForATooLongRetryAfter(): void
    {
        $client = $this->client([new Response(429, ["Retry-After" => "3600"])]);
        $e = self::catchException(fn() => $client->userAPI->getUser());
        self::assertSame(429, $e->getCode());
        self::assertCount(1, $this->history);
    }

    public function testNetworkErrorBecomesOxiSmsException(): void
    {
        $client = $this->client([new ConnectException("Could not resolve host", new Request("GET", "/user"))]);
        $e = self::catchException(fn() => $client->userAPI->getUser());
        self::assertSame(0, $e->getCode());
        self::assertTrue($e->isNetworkError());
        self::assertInstanceOf(ConnectException::class, $e->getPrevious());
        self::assertNull($e->getHttpStatus());
    }

    public function testApiErrorKeepsCodeMessageReasonAndDetails(): void
    {
        $client = $this->client([self::error(400, "Unknown merge fields", [
            "Reason" => "UNKNOWN_MERGE_FIELDS",
            "Details" => [["Field" => "FirstName", "MissingFor" => 2]],
        ])]);
        $e = self::catchException(fn() => $client->sendAPI->sendJSON("{}"));
        self::assertSame(400, $e->getCode());
        self::assertSame("Unknown merge fields", $e->getMessage());
        self::assertSame(OxiSmsException::REASON_UNKNOWN_MERGE_FIELDS, $e->getReason());
        self::assertSame([["Field" => "FirstName", "MissingFor" => 2]], $e->getDetails());
        self::assertSame(400, $e->getHttpStatus());
        self::assertStringContainsString("UNKNOWN_MERGE_FIELDS", (string)$e->getResponseBody());
        self::assertFalse($e->isNetworkError());
    }

    public function testErrorWithoutJsonBody(): void
    {
        $client = $this->client([new Response(502, [], "<html>Bad gateway</html>")]);
        $e = self::catchException(fn() => $client->userAPI->getUser());
        self::assertSame(502, $e->getCode());
        self::assertStringContainsString("502", $e->getMessage());
    }

    public function testInvalidJsonAnswerKeepsCode666(): void
    {
        $client = $this->client([new Response(200, [], "not json")]);
        $e = self::catchException(fn() => $client->userAPI->getUser());
        self::assertSame(666, $e->getCode());
    }

    public function testEmptyJsonListIsAnAnswerNotAnError(): void
    {
        $client = $this->client([self::json([])]);
        self::assertSame([], $client->blacklistsAPI->getBlacklistedPhoneNumbers());
    }

}
