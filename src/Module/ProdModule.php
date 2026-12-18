<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Module;

use BEAR\Package\Context\ProdModule as PackageProdModule;
use BEAR\Package\Module\ReadOnlyAppModule;
use BEAR\QiqModule\QiqProdModule;
use MyVendor\StreetNotices\Exception\MissingAllowedOriginException;
use Override;
use Ray\Di\AbstractModule;

use function getenv;

final class ProdModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        // The pages are public: in production the forms must be checked against the origin the site is served from.
        if ((string) getenv('STREET_NOTICES_ALLOWED_ORIGIN') === '') {
            throw new MissingAllowedOriginException('STREET_NOTICES_ALLOWED_ORIGIN');
        }

        $this->install(new PackageProdModule());
        $this->install(new ReadOnlyAppModule());
        $this->install(new QiqProdModule());
    }
}
