<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Query\NoticeShopQueryInterface;

/** Every notice of a shop, on all its pages, for the shop page to depend on; no page links here. */
class ShopNoticeIds extends ResourceObject
{
    public function __construct(
        private readonly NoticeShopQueryInterface $noticeShop,
    ) {
    }

    #[DependsOn(uri: 'app://self/notice?noticeId={noticeId}', key: 'notices')]
    public function onGet(int $shopId): static
    {
        $this->body = ['notices' => $this->noticeShop->noticeIdsOf($shopId)];

        return $this;
    }
}
