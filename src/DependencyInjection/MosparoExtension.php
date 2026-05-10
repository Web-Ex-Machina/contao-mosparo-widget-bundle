<?php

declare(strict_types=1);

namespace WEM\MosparoBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

/**
 * Adds the bundle services to the container.
 *
 * @author Web ex Machina <https://www.webexmachina.fr>
 */
class MosparoExtension extends Extension
{
    /**
     * {@inheritdoc}
     */
    public function getAlias(): string
    {
        return Configuration::ROOT_KEY;
    }

    /**
     * {@inheritdoc}
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();

        $config = $this->processConfiguration($configuration, $configs);

        $loader = new YamlFileLoader(
            $container,
            new FileLocator(__DIR__.'/../Resources/config')
        );

        $loader->load('services.yaml');

        $rootKey = $this->getAlias();

        $container->setParameter($rootKey.'.host', $config['host']);
        $container->setParameter($rootKey.'.uuid', $config['uuid']);
        $container->setParameter($rootKey.'.public_key', $config['public_key']);
        $container->setParameter($rootKey.'.private_key', $config['private_key']);
        $container->setParameter($rootKey.'.simple_css_link', $config['simple_css_link']);
        $container->setParameter($rootKey.'.advanced_css_link', $config['advanced_css_link']);
        $container->setParameter($rootKey.'.js_link', $config['js_link']);
    }
}
