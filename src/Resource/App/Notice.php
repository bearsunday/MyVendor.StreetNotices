<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\NoticeShop;
use MyVendor\StreetNotices\Query\NoticeQueryInterface;
use MyVendor\StreetNotices\Query\NoticeShopQueryInterface;

use function array_map;

#[Cacheable]
class Notice extends ResourceObject
{
    public function __construct(
        private readonly NoticeQueryInterface $notice,
        private readonly NoticeShopQueryInterface $noticeShop,
    ) {
    }

    #[Link(rel: 'goShop', href: 'app://self/shop{?shopId}')]
    #[Link(rel: 'goNoticeList', href: 'app://self/notices')]
    #[Link(rel: 'goShopList', href: 'app://self/shops')]
    #[JsonSchema('notice.json')]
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
            'shops' => array_map(static fn (NoticeShop $shop): array => [
                'shopId' => $shop->shopId,
                'shopName' => $shop->shopName,
            ], $this->noticeShop->list([$notice->noticeId])),
        ];

        return $this;
    }
}
