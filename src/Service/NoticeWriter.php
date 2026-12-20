<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Service;

use DateTimeInterface;
use MyVendor\StreetNotices\Input\NoticeInput;
use MyVendor\StreetNotices\Query\NoticeCommandInterface;
use MyVendor\StreetNotices\Query\NoticeQueryInterface;
use MyVendor\StreetNotices\Query\NoticeShopCommandInterface;
use Override;
use Ray\AuraSqlModule\Annotation\Transactional;

/** Not final: the transaction is woven into it. */
class NoticeWriter implements NoticeWriterInterface
{
    public function __construct(
        private readonly NoticeCommandInterface $noticeCmd,
        private readonly NoticeShopCommandInterface $noticeShopCmd,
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
    public function update(string $noticeId, NoticeInput $input): bool
    {
        // Checked after the UPDATE, which holds the write lock, so no delete can come before the links are written
        $this->noticeCmd->update($noticeId, $input->title, $input->body);
        if ($this->notice->item($noticeId) === null) {
            return false;
        }

        $this->noticeShopCmd->clear($noticeId);
        $this->link($noticeId, $input->shopIds);

        return true;
    }

    #[Override]
    #[Transactional]
    public function delete(string $noticeId): void
    {
        $this->noticeCmd->delete($noticeId);
    }

    /** @param list<int> $shopIds */
    private function link(string $noticeId, array $shopIds): void
    {
        foreach ($shopIds as $shopId) {
            $this->noticeShopCmd->link($noticeId, $shopId);
        }
    }
}
