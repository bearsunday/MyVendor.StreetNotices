<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Service;

use DateTimeInterface;
use MyVendor\StreetNotices\Input\NoticeInput;

/**
 * Each write is one transaction that has committed when the method returns, so a resource can
 * purge the cache after it and no read can store the state from before the write.
 */
interface NoticeWriterInterface
{
    public function add(string $noticeId, NoticeInput $input, DateTimeInterface $postedAt): void;

    /** @return list<int> The shops the notice was in before */
    public function update(string $noticeId, NoticeInput $input): array;

    /** @return list<int> The shops the notice was in */
    public function delete(string $noticeId): array;
}
