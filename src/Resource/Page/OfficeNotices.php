<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use MyVendor\StreetNotices\Resource\AbstractPageForward;

class OfficeNotices extends AbstractPageForward
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[Embed(rel: '_self', src: 'app://self/office-notices{?page}')]
    public function onGet(int $page = 1): static
    {
        return $this;
    }

    /** @param list<string> $shopIds */
    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $title, string $body, array $shopIds = []): static
    {
        $app = $this->resource->post('app://self/office-notices', ['title' => $title, 'body' => $body, 'shopIds' => $shopIds]);
        if ($app->code !== Code::CREATED) {
            return $this->forward($app);
        }

        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = $app->headers['Location'];
        $this->body = [];

        return $this;
    }
}
