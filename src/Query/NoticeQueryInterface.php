<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Query;

use MyVendor\StreetNotices\Entity\Notice;
use MyVendor\StreetNotices\Factory\NoticeFactory;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface NoticeQueryInterface
{
    #[DbQuery('notice_item', factory: NoticeFactory::class)]
    public function item(string $noticeId): Notice|null;

    /** Newest first. */
    #[DbQuery('notice_list')]
    #[Pager(perPage: 'perPage')]
    public function list(int $perPage = 20): PagesInterface;

    /**
     * The newest notices, without counting them.
     *
     * @return list<array<string, mixed>>
     */
    #[DbQuery('notice_latest')]
    public function latest(int $limit): array;

    /** The notices the shop is in, newest first. */
    #[DbQuery('notice_list_by_shop')]
    #[Pager(perPage: 'perPage')]
    public function listByShop(int $shopId, int $perPage = 20): PagesInterface;
}
