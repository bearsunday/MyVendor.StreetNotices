<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\Shop;
use MyVendor\StreetNotices\Query\ShopQueryInterface;

use function array_map;

#[Cacheable]
class Shops extends ResourceObject
{
    public function __construct(
        private readonly ShopQueryInterface $shop,
    ) {
    }

    #[Link(rel: 'goShop', href: 'app://self/shop{?shopId}')]
    #[Link(rel: 'goNoticeList', href: 'app://self/notices')]
    #[Link(rel: 'goShopList', href: 'app://self/shops')]
    #[JsonSchema('shopList.json')]
    public function onGet(): static
    {
        $this->body = [
            'shops' => array_map(static fn (Shop $shop): array => [
                'shopId' => $shop->shopId,
                'shopName' => $shop->shopName,
                'shopIntro' => $shop->shopIntro,
            ], $this->shop->list()),
        ];

        return $this;
    }
}
