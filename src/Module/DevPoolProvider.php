<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Module;

use BEAR\AppMeta\AbstractAppMeta;
use Override;
use Ray\Di\ProviderInterface;
use Symfony\Component\Cache\Adapter\AdapterInterface;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

/**
 * A pool that survives the request boundary, so a second request can be a hit.
 *
 * @implements ProviderInterface<AdapterInterface>
 */
final class DevPoolProvider implements ProviderInterface
{
    public function __construct(
        private readonly AbstractAppMeta $appMeta,
    ) {
    }

    #[Override]
    public function get(): AdapterInterface
    {
        return new FilesystemAdapter('observe-pool', 0, $this->appMeta->tmpDir . '/observe-pool');
    }
}
