<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Module;

use BEAR\Csrf\CsrfModule;
use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\HalRenderer;
use BEAR\Resource\Module\JsonSchemaModule;
use BEAR\Resource\RenderInterface;
use MyVendor\StreetNotices\Factory\NoticeFactory;
use MyVendor\StreetNotices\Interceptor\CanonicalQueryInterceptor;
use MyVendor\StreetNotices\Service\ClockInterface;
use MyVendor\StreetNotices\Service\IdGeneratorInterface;
use MyVendor\StreetNotices\Service\NoticePages;
use MyVendor\StreetNotices\Service\NoticeWriter;
use MyVendor\StreetNotices\Service\NoticeWriterInterface;
use MyVendor\StreetNotices\Service\SystemClock;
use MyVendor\StreetNotices\Service\UuidGenerator;
use Override;
use Ray\AuraSqlModule\AuraSqlModule;
use Ray\Di\Scope;
use Ray\MediaQuery\MediaQuerySqlModule;

use function getenv;
use function str_starts_with;

final class AppModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $appDir = $this->appMeta->appDir;
        $this->install(new PackageModule());
        $dsn = (string) (getenv('STREET_NOTICES_DB_DSN') ?: 'sqlite:' . $appDir . '/var/db/street-notices.sqlite3');
        // SQLite checks the foreign keys of notice_shops only when each connection asks for it
        $queries = str_starts_with($dsn, 'sqlite:') ? ['PRAGMA foreign_keys = ON'] : [];
        $this->install(new AuraSqlModule($dsn, (string) getenv('STREET_NOTICES_DB_USER'), (string) getenv('STREET_NOTICES_DB_PASSWORD'), '', [], $queries));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        // The notice feed renders HAL in every context, HTML included
        $this->bind(RenderInterface::class)->annotatedWith('hal')->to(HalRenderer::class);
        $this->bind(NoticeFactory::class)->in(Scope::SINGLETON);
        $this->bind(NoticePages::class)->in(Scope::SINGLETON);
        $this->bindInterceptor(
            $this->matcher->annotatedWith(Cacheable::class),
            $this->matcher->startsWith('onGet'),
            [CanonicalQueryInterceptor::class],
        );
        $this->bind(NoticeWriterInterface::class)->to(NoticeWriter::class);
        $this->bind(ClockInterface::class)->to(SystemClock::class);
        $this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
        $allowedOrigin = (string) getenv('STREET_NOTICES_ALLOWED_ORIGIN');
        $this->install($allowedOrigin === '' ? CsrfModule::withoutSameOriginCheck() : CsrfModule::withSameOriginCheck($allowedOrigin));
    }
}
