<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Notices extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/notices{?page}')]
    public function onGet(int $page = 1): static
    {
        return $this;
    }
}
