<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Service;

use MyVendor\StreetNotices\Entity\Notice;
use MyVendor\StreetNotices\Entity\NoticeShop;

/** One page of notices, newest first, with the shops of each notice. */
final readonly class NoticePage
{
    /**
     * @param list<Notice>                    $notices
     * @param array<string, list<NoticeShop>> $shops   by notice ID; a notice to the whole street has none, nor does any on a shop's page
     */
    public function __construct(
        public int $page,
        public int $lastPage,
        public array $notices,
        public array $shops,
    ) {
    }

    /** @return list<NoticeShop> */
    public function shopsOf(Notice $notice): array
    {
        return $this->shops[$notice->noticeId] ?? [];
    }
}
