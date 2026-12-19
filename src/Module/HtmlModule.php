<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use BEAR\Resource\HalRenderer;
use BEAR\Resource\RenderInterface;
use BEAR\Sunday\Extension\Error\ErrorInterface;
use MyVendor\StreetNotices\Error\ErrorPageHandler;
use MyVendor\StreetNotices\Renderer\StreetNoticesHelpers;
use Override;
use Qiq\Helpers;

final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->install(new QiqErrorModule());
        $this->bind(ErrorInterface::class)->to(ErrorPageHandler::class);
        $this->bind(Helpers::class)->to(StreetNoticesHelpers::class);
        $this->bind(RenderInterface::class)->annotatedWith('hal')->to(HalRenderer::class);
    }
}
