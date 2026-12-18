<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Story;

use Aura\Sql\ExtendedPdoInterface;
use MyVendor\StreetNotices\Fake\FakeClock;
use MyVendor\StreetNotices\Fake\FakeIdGenerator;
use MyVendor\StreetNotices\Service\ClockInterface;
use MyVendor\StreetNotices\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** The SQL of var/db/sql on a copy of the test database, with the clock and ids of the `test` context. */
final class PersistedModule extends AbstractModule
{
    public function __construct(
        private readonly ExtendedPdoInterface $pdo,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->bind(ExtendedPdoInterface::class)->toInstance($this->pdo);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
