<?php

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Psr\Http\Client\ClientInterface;
use Shiplico\ShiplicoClient;
use Shiplico\SymfonyBundle\DeliveryModes;
use Shiplico\SymfonyBundle\Webhook\ShiplicoConsumer;
use Shiplico\SymfonyBundle\Webhook\ShiplicoRequestParser;

return static function (ContainerConfigurator $container): void {
    // Without a secret, every message is refused.
    $container->parameters()->set('env(SHIPLICO_WEBHOOK_SECRET)', '');

    $container->services()
        ->set(ShiplicoClient::class)
            ->args([
                '$apiKey' => param('shiplico.api_key'),
                '$locale' => param('shiplico.locale'),
                '$maxRetries' => param('shiplico.max_retries'),
                '$httpClient' => service(ClientInterface::class)->nullOnInvalid(),
            ])

        ->set(DeliveryModes::class)
            ->args([service(ShiplicoClient::class), service('cache.app')])

        ->set(ShiplicoRequestParser::class)

        ->set(ShiplicoConsumer::class)
            ->args([service('event_dispatcher'), service('cache.app'), service(DeliveryModes::class)])
            ->tag('remote_event.consumer', ['consumer' => 'shiplico'])
    ;
};
