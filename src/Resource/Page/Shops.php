<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;

class Shops extends ResourceObject
{
    #[Embed(rel: '_self', src: 'app://self/shops')]
    public function onGet(): static
    {
        return $this;
    }
}
