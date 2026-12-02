<?php

declare(strict_types=1);

namespace Sangho\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Sangho\HttpClient;
use Sangho\SanghoClient;

/** Flux durable d'événements de la plateforme (Connect) : curseur, limite, sans réseau. */
class EventsTest extends TestCase
{
    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    /** @param list<Response> $responses */
    private function makeClient(array $responses, string $key = 'sk_test_abc123456789'): SanghoClient
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));
        $client = new SanghoClient($key, 'https://api.sangho.ga/v1', 30, 1);
        $http = (new \ReflectionProperty($client->events, 'http'))->getValue($client->events);
        (new \ReflectionProperty(HttpClient::class, 'guzzle'))->setValue($http, new Client(['handler' => $stack, 'http_errors' => false]));
        return $client;
    }

    public function testListAvecCurseurEtLimite(): void
    {
        $client = $this->makeClient([
            new Response(200, [], json_encode(['object' => 'list', 'data' => [], 'next_cursor' => 'cur_x', 'has_more' => false])),
        ]);
        $result = $client->events->list('cur_a', 50);
        $uri = (string) end($this->history)['request']->getUri();
        $this->assertStringContainsString('since=cur_a', $uri);
        $this->assertStringContainsString('limit=50', $uri);
        $this->assertSame('cur_x', $result['next_cursor']);
    }
}
