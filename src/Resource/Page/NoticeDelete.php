<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;

class NoticeDelete extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $noticeId): static
    {
        $app = $this->resource->delete('app://self/notice-delete', ['noticeId' => $noticeId]);
        $this->code = $app->code;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers['Location'] = $app->headers['Location'];

            return $this;
        }

        $this->body = $app->body;

        return $this;
    }
}
