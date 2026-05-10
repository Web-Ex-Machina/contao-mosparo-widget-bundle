<?php

declare(strict_types=1);

namespace WEM\MosparoBundle;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;

class Mosparo
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $mosparoSimpleCssLink,
        private readonly string $mosparoAdvancedCssLink,
        private readonly string $mosparoJsLink,
        private readonly string $mosparoHost,
        private readonly string $mosparoUuid,
        private readonly string $mosparoPublicKey,
        private readonly string $mosparoPrivateKey,
    ) {
    }
}
