<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Http;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\StreetNotices\Fake\FakeClock;
use MyVendor\StreetNotices\Fake\FakeCsrfToken;
use MyVendor\StreetNotices\Service\ClockInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** What tests/Http/html-index.php changes on `html-app`: the clock and the CSRF token are fixed. */
final class HtmlEntryModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class)->in(Scope::SINGLETON);
    }
}
