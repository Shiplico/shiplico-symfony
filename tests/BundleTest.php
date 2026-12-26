<?php

namespace Shiplico\SymfonyBundle\Tests;

use Shiplico\ShiplicoClient;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BundleTest extends WebTestCase
{
    private const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';

    private KernelBrowser $client;
    private Listener $listener;

    protected function setUp(): void
    {
        $_SERVER['SHIPLICO_KEY'] = 'shiplico_test';
        $_SERVER['SHIPLICO_WEBHOOK_SECRET'] = self::SECRET;
        $this->client = self::createClient();
        $this->client->disableReboot();
        self::getContainer()->get('cache.app')->clear();
        $this->listener = self::getContainer()->get(Listener::class);
    }

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        restore_exception_handler();
    }

    public function testTheClientUsesTheConfiguration(): void
    {
        self::getContainer()->get('test.shiplico')->orders->send('1001', ['reference' => 'CMD-1001']);

        [$method, $url, $options] = self::getContainer()->get(FakeApi::class)->requests[0];
        self::assertSame('PUT', $method);
        self::assertSame(ShiplicoClient::API_URL.'/orders/1001', $url);
        self::assertContains('Authorization: Bearer shiplico_test', $options['headers']);
        self::assertContains('Accept-Language: fr', $options['headers']);
    }

    public function testAMessageReachesTheListeners(): void
    {
        self::assertSame(202, $this->receive());
        self::assertSame(['any label.created', 'label 6A123'], $this->listener->calls);
    }

    public function testARepeatedMessageIsIgnored(): void
    {
        $this->receive();
        self::assertSame(202, $this->receive());
        self::assertCount(2, $this->listener->calls);

        $this->receive('msg_2');
        self::assertCount(4, $this->listener->calls);
    }

    public function testAMessageComesBackAfterAFailure(): void
    {
        $this->listener->fails = true;
        self::assertSame(500, $this->receive());

        $this->listener->fails = false;
        self::assertSame(202, $this->receive());
        self::assertContains('label 6A123', $this->listener->calls);
    }

    public function testABadSignatureIsRefused(): void
    {
        self::assertSame(401, $this->receive(secret: 'whsec_c2VjcmV0'));
        self::assertSame([], $this->listener->calls);
    }

    public function testTheCheckoutKeepsACopyOfTheDeliveryModes(): void
    {
        $api = self::getContainer()->get(FakeApi::class);
        $modes = self::getContainer()->get('test.delivery_modes');

        self::assertSame(990, $modes->all()[0]->priceFor('DE', 800));
        self::assertSame('Express delivery', $modes->all()[0]->name);
        self::assertCount(1, $api->requests);

        $api->mode = 'Tracked delivery';
        self::assertSame(202, $this->receive(type: 'delivery_modes.updated'));
        self::assertSame('Tracked delivery', $modes->all()[0]->name);
        self::assertCount(2, $api->requests);
    }

    public function testTheCheckoutKeepsTheOldModesWhenTheApiFails(): void
    {
        $api = self::getContainer()->get(FakeApi::class);
        $modes = self::getContainer()->get('test.delivery_modes');
        $modes->all();

        $cache = self::getContainer()->get('cache.app');
        $item = $cache->getItem('shiplico.delivery_modes');
        $cache->save($item->set(['expiresAt' => 0] + $item->get()));
        $api->status = 403;

        self::assertSame('Express delivery', $modes->all()[0]->name);
        self::assertSame('Express delivery', $modes->all()[0]->name);
        self::assertCount(2, $api->requests);
    }

    private function receive(string $id = 'msg_1', string $secret = self::SECRET, string $type = 'label.created'): int
    {
        $body = '{"type":"'.$type.'","timestamp":"2026-12-25T09:30:00+00:00","data":{"trackingNumber":"6A123"}}';
        $time = time();
        $signature = base64_encode(hash_hmac('sha256', "$id.$time.$body", (string) base64_decode(substr($secret, 6)), true));
        $this->client->request('POST', '/shiplico/webhook', server: [
            'HTTP_WEBHOOK_ID' => $id,
            'HTTP_WEBHOOK_TIMESTAMP' => (string) $time,
            'HTTP_WEBHOOK_SIGNATURE' => "v1,$signature",
        ], content: $body);

        return $this->client->getResponse()->getStatusCode();
    }
}
