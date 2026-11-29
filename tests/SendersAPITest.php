<?php

namespace Oxemis\OxiSms\Tests;

class SendersAPITest extends ApiTestCase
{

    public function testGetSenders(): void
    {
        $answer = ["OK" => ["ACME", "Promo"], "PENDING" => ["NewOne"], "BLOCKED" => ["Bank"]];
        $client = $this->client([self::json($answer), self::json($answer), self::json($answer), self::json($answer)]);
        $senders = $client->sendersAPI->getSenders();
        $this->assertRoute("GET", "/senders");
        self::assertSame(["ACME", "Promo"], $senders->getValidated());
        self::assertSame(["NewOne"], $senders->getPending());
        self::assertSame(["Bank"], $senders->getBlocked());
        self::assertTrue($senders->isValidated("acme"));
        self::assertFalse($senders->isValidated("NewOne"));
        self::assertSame(["ACME", "Promo"], $client->sendersAPI->getValidatedSenders());
        self::assertSame(["NewOne"], $client->sendersAPI->getPendingSenders());
        self::assertSame(["Bank"], $client->sendersAPI->getBlockedSenders());
    }

    public function testAddSender(): void
    {
        $client = $this->client([self::json(["OK" => ["ACME"], "ERRORS" => []])]);
        self::assertTrue($client->sendersAPI->addSender("ACME"));
        $this->assertRoute("POST", "/senders");
        self::assertSame(["sender" => "ACME"], $this->query());
    }

    public function testRefusedSenderIsAnAnswerNotAnException(): void
    {
        // HTTP 200 with ERRORS as an object indexed by the sender
        $answer = ["OK" => [], "ERRORS" => ["My Sender" => "Invalid sender: must be alphanumeric, no spaces, and 11 characters max."]];
        $client = $this->client([self::json($answer), self::json($answer)]);
        self::assertFalse($client->sendersAPI->addSender("My Sender"));
        $result = $client->sendersAPI->addSenderWithDetails("My Sender");
        self::assertFalse($result->isSuccess());
        self::assertSame(["My Sender" => "Invalid sender: must be alphanumeric, no spaces, and 11 characters max."], $result->getErrors());
    }

    public function testDeleteSender(): void
    {
        $client = $this->client([self::noContent(), self::json(["OK" => ["ACME"], "ERRORS" => []])]);
        self::assertTrue($client->sendersAPI->deleteSender("ACME"));
        $this->assertRoute("DELETE", "/senders");
        self::assertSame(["ACME"], $client->sendersAPI->deleteSenderWithDetails("ACME")->getOK());
    }

}
