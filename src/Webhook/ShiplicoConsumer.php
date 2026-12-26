<?php

namespace Shiplico\SymfonyBundle\Webhook;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\RemoteEvent\Consumer\ConsumerInterface;
use Symfony\Component\RemoteEvent\RemoteEvent;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Gives each message to the listeners of the application, once.
 *
 * @internal
 */
final class ShiplicoConsumer implements ConsumerInterface
{
    /** Shiplico sends a message again for almost six hours. */
    private const MEMORY = 86400;

    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    public function consume(RemoteEvent $event): void
    {
        if (!$event instanceof ShiplicoRemoteEvent) {
            throw new \LogicException(\sprintf('Expected a "%s", got a "%s".', ShiplicoRemoteEvent::class, $event::class));
        }

        $item = $this->cache->getItem('shiplico.webhook.'.hash('xxh128', $event->getId()));
        if ($item->isHit()) {
            return;
        }

        $this->dispatcher->dispatch($event->event);
        $this->dispatcher->dispatch($event->event, 'shiplico.'.$event->getName());

        // After the listeners: when one of them fails, the next attempt must reach it.
        $this->cache->save($item->set(true)->expiresAfter(self::MEMORY));
    }
}
