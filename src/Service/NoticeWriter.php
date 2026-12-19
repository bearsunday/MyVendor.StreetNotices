<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Service;

use DateTimeInterface;
use MyVendor\StreetNotices\Entity\NoticeShop;
use MyVendor\StreetNotices\Input\NoticeInput;
use MyVendor\StreetNotices\Query\NoticeCommandInterface;
use MyVendor\StreetNotices\Query\NoticeQueryInterface;
use MyVendor\StreetNotices\Query\NoticeShopCommandInterface;
use MyVendor\StreetNotices\Query\NoticeShopQueryInterface;
use Override;
use Ray\AuraSqlModule\Annotation\Transactional;

use function array_map;

/** Not final: the transaction is woven into it. */
class NoticeWriter implements NoticeWriterInterface
{
    public function __construct(
        private readonly NoticeCommandInterface $noticeCmd,
        private readonly NoticeShopCommandInterface $noticeShopCmd,
        private readonly NoticeShopQueryInterface $noticeShop,
        private readonly NoticeQueryInterface $notice,
    ) {
    }

    #[Override]
    #[Transactional]
    public function add(string $noticeId, NoticeInput $input, DateTimeInterface $postedAt): void
    {
        $this->noticeCmd->add($noticeId, $input->title, $input->body, $postedAt);
        $this->link($noticeId, $input->shopIds);
    }

    /** {@inheritDoc} */
    #[Override]
    #[Transactional]
    public function update(string $noticeId, NoticeInput $input): array|null
    {
        // Checked after the UPDATE, which holds the write lock, so no delete can come before the links are written
        $this->noticeCmd->update($noticeId, $input->title, $input->body);
        if ($this->notice->item($noticeId) === null) {
            return null;
        }

        $formerShopIds = $this->shopIdsOf($noticeId);
        $this->noticeShopCmd->clear($noticeId);
        $this->link($noticeId, $input->shopIds);

        return $formerShopIds;
    }

    /** {@inheritDoc} */
    #[Override]
    #[Transactional]
    public function delete(string $noticeId): array
    {
        $formerShopIds = $this->shopIdsOf($noticeId);
        $this->noticeCmd->delete($noticeId);

        return $formerShopIds;
    }

    /** @param list<int> $shopIds */
    private function link(string $noticeId, array $shopIds): void
    {
        foreach ($shopIds as $shopId) {
            $this->noticeShopCmd->link($noticeId, $shopId);
        }
    }

    /** @return list<int> */
    private function shopIdsOf(string $noticeId): array
    {
        return array_map(static fn (NoticeShop $shop): int => $shop->shopId, $this->noticeShop->list([$noticeId]));
    }
}
