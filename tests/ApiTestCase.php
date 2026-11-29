<?php

namespace Oxemis\OxiSms\Tests;

use ArrayObject;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Oxemis\OxiSms\OxiSmsClient;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Throwable;

/**
 * Base of the tests: the API is simulated by a Guzzle MockHandler, no request leaves the machine.
 */
abstract class ApiTestCase extends TestCase
{

    /** @var ArrayObject<int, mixed> Requests sent, filled by the history middleware of Guzzle */
    protected ArrayObject $history;

    /**
     * Client whose answers are taken, in order, from $queue.
     *
     * @param list<Response|Throwable> $queue
     * @param array{base_url?: string, max_retries?: int, user_agent?: string} $options
     */
    protected function client(array $queue, array $options = []): OxiSmsClient
    {
        $this->history = new ArrayObject();
        $container = $this->history;
        $stack = HandlerStack::create(new MockHandler($queue));
        $stack->push(Middleware::history($container));
        $options["handler"] = $stack;
        return new OxiSmsClient("my-login", "my-password", $options);
    }

    /**
     * A JSON answer.
     *
     * @param array<string, string> $headers
     */
    protected static function json(mixed $data, int $status = 200, array $headers = []): Response
    {
        return new Response($status, ["Content-Type" => "application/json"] + $headers, (string)json_encode($data));
    }

    protected static function noContent(): Response
    {
        return new Response(204);
    }

    /**
     * The error answer of the API (send_response() of api.oxisms.com).
     *
     * @param array<string, mixed> $extra
     */
    protected static function error(int $code, string $message, array $extra = []): Response
    {
        return self::json(["Code" => $code, "Message" => $message] + $extra, $code);
    }

    protected function request(int $index = -1): RequestInterface
    {
        $count = count($this->history);
        self::assertGreaterThan(0, $count, "No request was sent.");
        $entry = $this->history[$index < 0 ? $count + $index : $index] ?? null;
        self::assertIsArray($entry);
        self::assertInstanceOf(RequestInterface::class, $entry["request"] ?? null);
        return $entry["request"];
    }

    /**
     * Query parameters of a request.
     *
     * @return array<mixed>
     */
    protected function query(int $index = -1): array
    {
        parse_str($this->request($index)->getUri()->getQuery(), $query);
        return $query;
    }

    /**
     * JSON body of a request, decoded as associative arrays.
     *
     * @return array<mixed>
     */
    protected function body(int $index = -1): array
    {
        $body = json_decode((string)$this->request($index)->getBody(), true);
        self::assertIsArray($body);
        return $body;
    }

    protected function assertRoute(string $method, string $path, int $index = -1): void
    {
        $request = $this->request($index);
        self::assertSame($method, $request->getMethod());
        self::assertSame($path, $request->getUri()->getPath());
    }

    /**
     * @param callable(): mixed $call
     * @return \Oxemis\OxiSms\OxiSmsException
     */
    protected static function catchException(callable $call): \Oxemis\OxiSms\OxiSmsException
    {
        try {
            $call();
        } catch (\Oxemis\OxiSms\OxiSmsException $e) {
            return $e;
        } catch (Throwable $e) {
            self::fail("Unexpected " . get_class($e) . ": " . $e->getMessage());
        }
        self::fail("No exception was thrown.");
    }

}
