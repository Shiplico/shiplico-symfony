<?php

namespace Shiplico\SymfonyBundle\Tests;

use Shiplico\ShiplicoClient;
use Shiplico\SymfonyBundle\DeliveryModes;
use Shiplico\SymfonyBundle\ShiplicoBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new ShiplicoBundle()];
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/shiplico-symfony-'.self::VERSION;
    }

    public function getLogDir(): string
    {
        return $this->getCacheDir();
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'http_client' => ['mock_response_factory' => FakeApi::class],
            'cache' => ['app' => 'cache.adapter.filesystem'],
        ]);
        $container->extension('shiplico', ['locale' => 'fr']);
        $container->services()
            ->alias('test.shiplico', ShiplicoClient::class)->public()
            ->alias('test.delivery_modes', DeliveryModes::class)->public()
            ->set(FakeApi::class)->public()
            ->set(Listener::class)->public()->autoconfigure()
            ->set('logger', \Psr\Log\NullLogger::class)
        ;
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@ShiplicoBundle/config/routes.php');
    }
}
