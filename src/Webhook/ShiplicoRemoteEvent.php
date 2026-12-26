<?php

namespace Shiplico\SymfonyBundle\Webhook;

use Shiplico\WebhookEvent;
use Symfony\Component\RemoteEvent\RemoteEvent;

/**
 * Carries the message of Shiplico through Messenger.
 *
 * @internal
 */
final class ShiplicoRemoteEvent extends RemoteEvent
{
    public function __construct(
        public readonly WebhookEvent $event,
    ) {
        parent::__construct($event->type, $event->id, $event->data);
    }
}
