<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{    
    public const ROOT_KEY = 'wem_mosparo';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ROOT_KEY);

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('simple_css_link')
                    ->info('Simple CSS link to implement.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:mosparoSimpleCssLink)%')
                ->end()
                ->scalarNode('advanced_css_link')
                    ->info('Advanced CSS link to implement.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:mosparoAdvancedCssLink)%')
                ->end()
                ->scalarNode('js_link')
                    ->info('JS link to implement.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:mosparoJsLink)%')
                ->end()
                ->scalarNode('host')
                    ->info('Mosparo Host.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:mosparoHost)%')
                ->end()
                ->scalarNode('uuid')
                    ->info('Mosparo UUID.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:mosparoUuid)%')
                ->end()
                ->scalarNode('public_key')
                    ->info('Mosparo Public Key.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:mosparoPublicKey)%')
                ->end()
                ->scalarNode('private_key')
                    ->info('Mosparo Private Key.')
                    ->treatNullLike('')
                    ->defaultValue('%env(resolve:mosparoPrivateKey)%')
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
