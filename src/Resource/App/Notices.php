<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\Notice;
use MyVendor\StreetNotices\Entity\NoticeShop;
use MyVendor\StreetNotices\Service\NoticePages;

use function array_map;

#[Cacheable]
class Notices extends ResourceObject
{
    public function __construct(
        private readonly NoticePages $noticePages,
    ) {
    }

    #[Link(rel: 'goNotice', href: 'app://self/notice{?noticeId}')]
    #[Link(rel: 'goShop', href: 'app://self/shop{?shopId}')]
    #[Link(rel: 'goNoticeList', href: 'app://self/notices{?page}')]
    #[Link(rel: 'goShopList', href: 'app://self/shops')]
    #[Link(rel: 'goOfficeNoticeList', href: 'app://self/office-notices')]
    #[JsonSchema('noticeList.json')]
    public function onGet(int $page = 1): static
    {
        $noticePage = $this->noticePages->all($page);
        $this->body = [
            'page' => $noticePage->page,
            'lastPage' => $noticePage->lastPage,
            'notices' => array_map(static fn (Notice $notice): array => [
                'noticeId' => $notice->noticeId,
                'title' => $notice->title,
                'postedAt' => $notice->postedAt,
                'shops' => array_map(static fn (NoticeShop $shop): array => [
                    'shopId' => $shop->shopId,
                    'shopName' => $shop->shopName,
                ], $noticePage->shopsOf($notice)),
            ], $noticePage->notices),
        ];

        return $this;
    }
}
