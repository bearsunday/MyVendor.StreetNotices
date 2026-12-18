<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Entity;

/** A shop a notice is for. */
final readonly class NoticeShop
{
    public function __construct(
        public string $noticeId,
        public int $shopId,
        public string $shopName,
    ) {
    }
}
