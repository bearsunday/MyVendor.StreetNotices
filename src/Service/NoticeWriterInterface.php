<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Service;

use DateTimeInterface;
use MyVendor\StreetNotices\Input\NoticeInput;

/**
 * Each write is one transaction that has committed when the method returns.
 */
interface NoticeWriterInterface
{
    public function add(string $noticeId, NoticeInput $input, DateTimeInterface $postedAt): void;

    /** @return bool false, with nothing written, when there is no such notice */
    public function update(string $noticeId, NoticeInput $input): bool;

    public function delete(string $noticeId): void;
}
