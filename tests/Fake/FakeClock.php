<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Fake;

use DateTimeImmutable;
use MyVendor\StreetNotices\Service\ClockInterface;
use Override;

/** The "now" of bin/gen-fake.php: 2026-12-15 10:00 in Japan. */
final class FakeClock implements ClockInterface
{
    public const string NOW = '2026-12-15T01:00:00Z';

    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::NOW);
    }
}
