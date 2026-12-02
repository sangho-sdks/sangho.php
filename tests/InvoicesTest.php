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

/** Factures : création sans client enregistré, relance, duplication, lien, réglages. */
class InvoicesTest extends TestCase
{
    private const INVOICE_ID = 'inv_1';
    private const LINE_ITEMS = [['name' => 'Robe', 'unit_amount' => 15000, 'quantity' => 1]];

    /** @var list<array{request: \Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    /** @param list<Response> $responses */
    private function makeClient(array $responses, string $key = 'sk_test_abc123456789'): SanghoClient
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));
        $client = new SanghoClient($key, 'https://api.sangho.ga/v1', 30, 1);
        $http = (new \ReflectionProperty($client->invoices, 'http'))->getValue($client->invoices);
        (new \ReflectionProperty(HttpClient::class, 'guzzle'))->setValue($http, new Client(['handler' => $stack, 'http_errors' => false]));
        return $client;
    }

    private function lastBody(): array
    {
        return json_decode((string) end($this->history)['request']->getBody(), true);
    }

    public function testCreateSansClientEnregistre(): void
    {
        $client = $this->makeClient([new Response(201, [], json_encode(['id' => self::INVOICE_ID, 'object' => 'invoice']))]);
        $client->invoices->create([
            'line_items' => self::LINE_ITEMS,
            'client_name' => 'Ada Lovelace',
            'client_email' => 'ada@example.com',
            'save_customer' => true,
        ]);
        $this->assertSame([
            'line_items' => self::LINE_ITEMS,
            'client_name' => 'Ada Lovelace',
            'client_email' => 'ada@example.com',
            'save_customer' => true,
        ], $this->lastBody());
    }

    public function testSendEtRemindAvecDestinataire(): void
    {
        $client = $this->makeClient([
            new Response(200, [], json_encode(['id' => self::INVOICE_ID, 'status' => 'open'])),
            new Response(200, [], json_encode(['id' => self::INVOICE_ID])),
        ]);
        $client->invoices->send(self::INVOICE_ID, 'autre@example.com');
        $this->assertSame(['to' => 'autre@example.com'], $this->lastBody());
        $client->invoices->remind(self::INVOICE_ID, 'autre@example.com');
        $this->assertSame(['to' => 'autre@example.com'], $this->lastBody());
    }

    public function testDuplicateEtRotateLink(): void
    {
        $client = $this->makeClient([
            new Response(201, [], json_encode(['id' => 'inv_2', 'status' => 'draft'])),
            new Response(200, [], json_encode(['id' => self::INVOICE_ID, 'hosted_url' => 'https://pay.sangho.ga/x'])),
        ]);
        $this->assertSame('inv_2', $client->invoices->duplicate(self::INVOICE_ID)['id']);
        $this->assertStringStartsWith('https://', $client->invoices->rotateLink(self::INVOICE_ID)['hosted_url']);
    }

    public function testSettingsRetrieveEtUpdate(): void
    {
        $client = $this->makeClient([
            new Response(200, [], json_encode(['object' => 'invoice_settings', 'number_prefix' => 'INV-'])),
            new Response(200, [], json_encode(['object' => 'invoice_settings', 'custom_payment_url' => 'https://x.y/pay'])),
        ]);
        $this->assertSame('INV-', $client->invoices->settings->retrieve()['number_prefix']);
        $result = $client->invoices->settings->update(['custom_payment_url' => 'https://x.y/pay']);
        $this->assertSame(['custom_payment_url' => 'https://x.y/pay'], $this->lastBody());
        $this->assertSame('https://x.y/pay', $result['custom_payment_url']);
    }
}
