<?php

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('shiplico_webhook', '/shiplico/webhook')
        ->controller('webhook.controller::handle')
        ->defaults(['type' => 'shiplico'])
        ->methods(['POST'])
    ;
};
