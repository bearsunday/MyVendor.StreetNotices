<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Module;

use MyVendor\StreetNotices\Fake\FakeClock;
use MyVendor\StreetNotices\Fake\FakeIdGenerator;
use MyVendor\StreetNotices\Fake\FakeSqlQuery;
use MyVendor\StreetNotices\Service\ClockInterface;
use MyVendor\StreetNotices\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

/** The `test` context: var/fake/*.jsonl in memory, a fixed clock and sequential ids. */
final class TestModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
        // #[Transactional] opens a transaction; keep it off the database file
        $this->bind()->annotatedWith('pdo_dsn')->toInstance('sqlite::memory:');
    }
}
