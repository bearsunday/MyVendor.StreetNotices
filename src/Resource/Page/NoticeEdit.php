<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;

class NoticeEdit extends ResourceObject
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
        $app = $this->resource->put('app://self/notice-edit', [
            'noticeId' => $noticeId,
            'title' => $title,
            'body' => $body,
            'shopIds' => $shopIds,
        ]);
        $this->code = $app->code;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers['Location'] = $app->headers['Location'];

            return $this;
        }

        $this->body = $app->body;

        return $this;
    }
}
