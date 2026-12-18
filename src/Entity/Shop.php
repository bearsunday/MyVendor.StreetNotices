<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Entity;

final readonly class Shop
{
    public function __construct(
        public int $shopId,
        public string $shopName,
        public string $shopIntro,
    ) {
    }
}
