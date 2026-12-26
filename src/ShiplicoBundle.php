<?php

namespace Shiplico\SymfonyBundle;

use Shiplico\SymfonyBundle\Webhook\ShiplicoRequestParser;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class ShiplicoBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('api_key')->defaultValue('%env(SHIPLICO_KEY)%')->cannotBeEmpty()->info('The key of the shop.')->end()
                ->enumNode('locale')->values([null, 'en', 'fr'])->defaultNull()->info('The language of the problems of an order.')->end()
                ->integerNode('max_retries')->defaultValue(2)->min(0)->info('The number of new attempts after a failure.')->end()
            ->end()
        ;
    }

    /**
     * @param array{api_key: string, locale: string|null, max_retries: int} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');
        $container->parameters()
            ->set('shiplico.api_key', $config['api_key'])
            ->set('shiplico.locale', $config['locale'])
            ->set('shiplico.max_retries', $config['max_retries'])
        ;
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $webhook = ['routing' => ['shiplico' => [
            'service' => ShiplicoRequestParser::class,
            'secret' => '%env(SHIPLICO_WEBHOOK_SECRET)%',
        ]]];

        // The component has its own root key since Symfony 8.2.
        if ($builder->hasExtension('webhook')) {
            $builder->prependExtensionConfig('webhook', $webhook);
        } else {
            $builder->prependExtensionConfig('framework', ['webhook' => $webhook]);
        }
    }
}
