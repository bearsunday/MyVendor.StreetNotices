<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Shop extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/shop{?shopId,page}')]
    public function onGet(int $shopId, int $page = 1): static
    {
        return $this;
    }
}
