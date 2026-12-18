<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\ResourceInterface;
use MyVendor\StreetNotices\Resource\AbstractPageForward;

class NoticeEdit extends AbstractPageForward
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    /** @param list<string> $shopIds No shop checked sends none: the notice is then for the whole street */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $noticeId, string $title, string $body, array $shopIds = []): static
    {
        return $this->forward($this->resource->put('app://self/notice-edit', [
            'noticeId' => $noticeId,
            'title' => $title,
            'body' => $body,
            'shopIds' => $shopIds,
        ]));
    }
}
