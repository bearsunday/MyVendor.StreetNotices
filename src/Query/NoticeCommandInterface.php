<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Query;

use DateTimeInterface;
use Ray\MediaQuery\Annotation\DbQuery;

interface NoticeCommandInterface
{
    #[DbQuery('notice_add')]
    public function add(string $noticeId, string $title, string $body, DateTimeInterface $postedAt): void;

    /** Leaves the time the notice was posted as it is. */
    #[DbQuery('notice_update')]
    public function update(string $noticeId, string $title, string $body): void;

    /** Deletes the links to its shops too; the shops stay. */
    #[DbQuery('notice_delete')]
    public function delete(string $noticeId): void;
}
