<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class OfficeNotice extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/office-notice{?noticeId}')]
    public function onGet(string $noticeId): static
    {
        return $this;
    }
}
