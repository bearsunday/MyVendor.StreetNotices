<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface NoticeShopCommandInterface
{
    #[DbQuery('notice_shop_clear')]
    public function clear(string $noticeId): void;

    #[DbQuery('notice_shop_link')]
    public function link(string $noticeId, int $shopId): void;
}
