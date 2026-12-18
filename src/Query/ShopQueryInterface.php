<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Query;

use MyVendor\StreetNotices\Entity\Shop;
use Ray\MediaQuery\Annotation\DbQuery;

interface ShopQueryInterface
{
    #[DbQuery('shop_item')]
    public function item(int $shopId): Shop|null;

    /** @return list<Shop> */
    #[DbQuery('shop_list')]
    public function list(): array;
}
