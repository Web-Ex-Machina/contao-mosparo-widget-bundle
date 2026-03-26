<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('mosparo_captcha');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('simplecsslink')
                    ->info('Simple CSS link to implement.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:MOSPARO_SIMPLE_CSS_LINK)%')
                ->end()
                ->scalarNode('advancedcsslink')
                    ->info('Advanced CSS link to implement.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:MOSPARO_ADVANCED_CSS_LINK)%')
                ->end()
                ->scalarNode('jslink')
                    ->info('JS link to implement.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:MOSPARO_JS_LINK)%')
                ->end()
                ->scalarNode('host')
                    ->info('Mosparo Host.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:MOSPARO_HOST)%')
                ->end()
                ->scalarNode('uuid')
                    ->info('Mosparo UUID.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:MOSPARO_UUID)%')
                ->end()
                ->scalarNode('publickey')
                    ->info('Mosparo Public Key.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:MOSPARO_PUBLIC_KEY)%')
                ->end()
                ->scalarNode('privatekey')
                    ->info('Mosparo Private Key.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:MOSPARO_PRIVATE_KEY)%')
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
