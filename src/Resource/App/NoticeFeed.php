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
class NoticeFeed extends ResourceObject
{
    public const int SIZE = 10;

    public function __construct(
        private readonly NoticePages $noticePages,
    ) {
    }

    #[Link(rel: 'goNotice', href: 'app://self/notice{?noticeId}')]
    #[JsonSchema('noticeFeed.json')]
    public function onGet(): static
    {
        $noticePage = $this->noticePages->latest(self::SIZE);
        $this->body = [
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
