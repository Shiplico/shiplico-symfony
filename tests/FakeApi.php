<?php

namespace Shiplico\SymfonyBundle\Tests;

use Symfony\Component\HttpClient\Response\MockResponse;

final class FakeApi
{
    /** @var list<array{string, string, array<string, mixed>}> */
    public array $requests = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        $this->requests[] = [$method, $url, $options];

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
