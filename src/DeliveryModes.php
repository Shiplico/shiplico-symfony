<?php

namespace Shiplico\SymfonyBundle;

use Psr\Cache\CacheItemPoolInterface;
use Shiplico\DeliveryMode;
use Shiplico\Exception\ExceptionInterface;
use Shiplico\ShiplicoClient;

/**
 * Keeps a copy of the delivery modes, so the checkout does not wait for the API.
 */
class DeliveryModes
{
    private const KEY = 'shiplico.delivery_modes';
    private const MAX_AGE = 86400;
    private const RETRY_DELAY = 300;

    public function __construct(
        private readonly ShiplicoClient $shiplico,
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    /**
     * Gives the modes that the merchant offers at the checkout.
     *
     * When the API does not answer, the checkout keeps the old modes.
     *
     * @return list<DeliveryMode>
     *
     * @throws ExceptionInterface when there is no copy yet and the API does not answer
     */
    public function all(): array
    {
        /** @var array{modes: list<array<string, mixed>>, expiresAt: int}|null $copy */
        $copy = $this->cache->getItem(self::KEY)->get();
        if (null !== $copy && time() < $copy['expiresAt']) {
            return array_map(DeliveryMode::fromArray(...), $copy['modes']);
        }

        try {
            return $this->refresh();
        } catch (ExceptionInterface $exception) {
            if (null === $copy) {
                throw $exception;
            }
            $this->save($copy['modes'], self::RETRY_DELAY);

            return array_map(DeliveryMode::fromArray(...), $copy['modes']);
        }
    }

    /**
     * Reads the modes now. The bundle calls it when the message "delivery_modes.updated" arrives.
     *
     * @return list<DeliveryMode>
     *
     * @throws ExceptionInterface
     */
    public function refresh(): array
    {
        $modes = $this->shiplico->deliveryModes->list();
        $this->save(array_map(get_object_vars(...), $modes), self::MAX_AGE);

        return $modes;
    }

    /**
     * @param list<array<string, mixed>> $modes
     */
    private function save(array $modes, int $age): void
    {
        $this->cache->save($this->cache->getItem(self::KEY)->set(['modes' => $modes, 'expiresAt' => time() + $age]));
    }
}
