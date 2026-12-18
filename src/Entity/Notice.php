<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Entity;

final readonly class Notice
{
    public function __construct(
        public string $noticeId,
        public string $title,
        public string $body,
        public string $postedAt,
    ) {
    }
}
