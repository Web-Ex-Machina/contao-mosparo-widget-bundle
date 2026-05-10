<?php

declare(strict_types=1);

namespace WEM\MosparoBundle;

use WEM\MosparoBundle\DependencyInjection\MosparoExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Configures the Contao Mosparo bundle.
 *
 * @author Web ex Machina <https://www.webexmachina.fr>
 */
class MosparoBundle extends Bundle
{
	public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function getContainerExtension(): MosparoExtension
    {
        return new MosparoExtension();
    }

    /**
     * {@inheritdoc}
     */
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
    }
}
