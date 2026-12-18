<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use MyVendor\StreetNotices\Resource\AbstractPageForward;

class NoticeDelete extends AbstractPageForward
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $noticeId): static
    {
        return $this->forward($this->resource->delete('app://self/notice-delete', ['noticeId' => $noticeId]));
    }
}
