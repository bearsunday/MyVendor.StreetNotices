<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\RepositoryModule\Annotation\DependsOn;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\Notice;
use MyVendor\StreetNotices\Query\ShopQueryInterface;
use MyVendor\StreetNotices\Service\NoticePages;

use function array_map;

#[Cacheable]
class Shop extends ResourceObject
{
    public function __construct(
        private readonly ShopQueryInterface $shop,
        private readonly NoticePages $noticePages,
    ) {
    }

    #[Link(rel: 'goNotice', href: 'app://self/notice{?noticeId}')]
    #[Link(rel: 'goShop', href: 'app://self/shop{?shopId,page}')]
    #[Link(rel: 'goShopList', href: 'app://self/shops')]
    #[Link(rel: 'goNoticeList', href: 'app://self/notices')]
    #[JsonSchema('shop.json')]
    #[DependsOn(uri: 'app://self/shop-notice-ids?shopId={shopId}')]
    public function onGet(int $shopId, int $page = 1): static
    {
        $shop = $this->shop->item($shopId);
        if ($shop === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Shop not found', 'shopId' => $shopId];

            return $this;
        }

        $noticePage = $this->noticePages->ofShop($shopId, $page);
        $this->body = [
            'shopId' => $shop->shopId,
            'shopName' => $shop->shopName,
            'shopIntro' => $shop->shopIntro,
            'page' => $noticePage->page,
            'lastPage' => $noticePage->lastPage,
            'notices' => array_map(static fn (Notice $notice): array => [
                'noticeId' => $notice->noticeId,
                'title' => $notice->title,
                'postedAt' => $notice->postedAt,
            ], $noticePage->notices),
        ];

        return $this;
    }
}
