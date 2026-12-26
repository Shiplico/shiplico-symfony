<?php

namespace Shiplico\SymfonyBundle\Tests;

use Shiplico\WebhookEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class Listener
{
    /** @var list<string> */
    public array $calls = [];
    public bool $fails = false;

    #[AsEventListener]
    public function onAnyEvent(WebhookEvent $event): void
    {
        $this->calls[] = 'any '.$event->type;
    }

    #[AsEventListener('shiplico.label.created')]
    public function onLabelCreated(WebhookEvent $event): void
    {
        if ($this->fails) {
            throw new \RuntimeException('The listener fails.');
        }
        $this->calls[] = 'label '.$event->data['trackingNumber'];
    }
}
