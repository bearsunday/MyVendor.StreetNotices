<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Query;

use MyVendor\StreetNotices\Entity\NoticeShop;
use Ray\MediaQuery\Annotation\DbQuery;

interface NoticeShopQueryInterface
{
    /**
     * The shops of the notices, in shop order.
     *
     * @param non-empty-list<string> $noticeIds
     *
     * @return list<NoticeShop>
     */
    #[DbQuery('notice_shop_list')]
    public function list(array $noticeIds): array;

    /** @return list<array{noticeId: string}> */
    #[DbQuery('notice_id_list_by_shop')]
    public function noticeIdsOf(int $shopId): array;
}
