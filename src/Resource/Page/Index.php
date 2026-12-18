<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;

/** The app opens on the notice list. */
class Index extends ResourceObject
{
    public function onGet(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = '/notices';
        $this->view = '';

        return $this;
    }
}
