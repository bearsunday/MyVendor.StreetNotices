<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\Purge;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\Notice;
use MyVendor\StreetNotices\Entity\NoticeShop;
use MyVendor\StreetNotices\Entity\Shop;
use MyVendor\StreetNotices\Input\NoticeInput;
use MyVendor\StreetNotices\Query\NoticeCommandInterface;
use MyVendor\StreetNotices\Query\NoticeShopCommandInterface;
use MyVendor\StreetNotices\Query\ShopQueryInterface;
use MyVendor\StreetNotices\Service\ClockInterface;
use MyVendor\StreetNotices\Service\IdGeneratorInterface;
use MyVendor\StreetNotices\Service\NoticePages;
use Ray\AuraSqlModule\Annotation\Transactional;
use Ray\InputQuery\Attribute\Input;

use function array_diff;
use function array_map;
use function array_values;

class OfficeNotices extends ResourceObject
{
    public function __construct(
        private readonly NoticePages $noticePages,
        private readonly ShopQueryInterface $shop,
        private readonly NoticeCommandInterface $noticeCmd,
        private readonly NoticeShopCommandInterface $noticeShopCmd,
        private readonly ClockInterface $clock,
        private readonly IdGeneratorInterface $idGenerator,
    ) {
    }

    #[Link(rel: 'goOfficeNotice', href: 'app://self/office-notice{?noticeId}')]
    #[Link(rel: 'doCreateNotice', href: 'app://self/office-notices', method: 'post')]
    #[Link(rel: 'goOfficeNoticeList', href: 'app://self/office-notices{?page}')]
    #[Link(rel: 'goNoticeList', href: 'app://self/notices')]
    #[JsonSchema('officeNoticeList.json')]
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
            'shops' => array_map(static fn (Shop $shop): array => [
                'shopId' => $shop->shopId,
                'shopName' => $shop->shopName,
            ], $this->shop->list()),
        ];

        return $this;
    }

    #[Transactional]
    #[Purge(uri: 'app://self/notices')]
    #[Purge(uri: 'app://self/notice-feed')]
    #[Purge(uri: 'app://self/shop?shopId={changedShopIds*}')]
    #[JsonSchema(schema: 'noticeRef.json', params: 'notice_create.json')]
    public function onPost(#[Input]
    NoticeInput $input,): static
    {
        $unknown = array_values(array_diff($input->shopIds, array_map(static fn (Shop $shop): int => $shop->shopId, $this->shop->list())));
        if ($unknown !== []) {
            $this->code = Code::BAD_REQUEST;
            $this->body = ['message' => 'Shop not found', 'shopIds' => $input->shopIds];

            return $this;
        }

        $noticeId = $this->idGenerator->next();
        $this->noticeCmd->add($noticeId, $input->title, $input->body, $this->clock->now());
        foreach ($input->shopIds as $shopId) {
            $this->noticeShopCmd->link($noticeId, $shopId);
        }

        $this->code = Code::CREATED;
        $this->headers['Location'] = '/office-notice?noticeId=' . $noticeId;
        $this->body = ['noticeId' => $noticeId, 'changedShopIds' => $input->shopIds];

        return $this;
    }
}
