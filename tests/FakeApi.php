<?php

namespace Shiplico\SymfonyBundle\Tests;

use Symfony\Component\HttpClient\Response\MockResponse;

final class FakeApi
{
    /** @var list<array{string, string, array<string, mixed>}> */
    public array $requests = [];

    public string $mode = 'Express delivery';

    public int $status = 200;

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        $this->requests[] = [$method, $url, $options];

        if (str_ends_with($url, '/delivery-modes')) {
            return new MockResponse((string) json_encode(['totalItems' => 1, 'member' => [[
                'id' => '01a2b37d-e983-759f-9665-cf30719afbec',
                'name' => $this->mode,
                'carrier' => 'ups',
                'carrierName' => 'UPS',
                'service' => 'ups_standard',
                'currency' => 'EUR',
                'prices' => [['country' => 'DE', 'maxWeight' => 1000, 'amount' => 990]],
            ]]]), ['http_code' => $this->status]);
        }

        return new MockResponse((string) json_encode([
            'id' => '1001',
            'reference' => 'CMD-1001',
            'status' => 'ready',
            'problems' => [],
            'parcels' => [],
            'placedAt' => '2027-01-15T10:30:00+01:00',
            'importedAt' => '2027-01-15T10:31:00+01:00',
        ]));
    }
}
