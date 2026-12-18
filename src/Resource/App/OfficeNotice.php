<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\NoticeShop;
use MyVendor\StreetNotices\Entity\Shop;
use MyVendor\StreetNotices\Query\NoticeQueryInterface;
use MyVendor\StreetNotices\Query\NoticeShopQueryInterface;
use MyVendor\StreetNotices\Query\ShopQueryInterface;

use function array_map;

class OfficeNotice extends ResourceObject
{
    public function __construct(
        private readonly NoticeQueryInterface $notice,
        private readonly NoticeShopQueryInterface $noticeShop,
        private readonly ShopQueryInterface $shop,
    ) {
    }

    #[Link(rel: 'doUpdateNotice', href: 'app://self/notice-edit{?noticeId}', method: 'put')]
    #[Link(rel: 'doDeleteNotice', href: 'app://self/notice-delete{?noticeId}', method: 'delete')]
    #[Link(rel: 'goNotice', href: 'app://self/notice{?noticeId}')]
    #[Link(rel: 'goOfficeNoticeList', href: 'app://self/office-notices')]
    #[JsonSchema('officeNotice.json')]
    public function onGet(string $noticeId): static
    {
        $notice = $this->notice->item($noticeId);
        if ($notice === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Notice not found', 'noticeId' => $noticeId];

            return $this;
        }

        $this->body = [
            'noticeId' => $notice->noticeId,
            'title' => $notice->title,
            'body' => $notice->body,
            'postedAt' => $notice->postedAt,
            'shopIds' => array_map(static fn (NoticeShop $shop): int => $shop->shopId, $this->noticeShop->list([$notice->noticeId])),
            'shops' => array_map(static fn (Shop $shop): array => [
                'shopId' => $shop->shopId,
                'shopName' => $shop->shopName,
            ], $this->shop->list()),
        ];

        return $this;
    }
}
