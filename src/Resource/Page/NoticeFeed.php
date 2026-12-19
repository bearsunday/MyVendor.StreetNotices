<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\Page;

use BEAR\RepositoryModule\Annotation\Cacheable;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\RenderInterface;
use BEAR\Resource\ResourceObject;
use Override;
use Ray\Di\Di\Inject;
use Ray\Di\Di\Named;

/** Read as HAL by the shopping street's homepage, from any site. */
#[Cacheable]
class NoticeFeed extends ResourceObject
{
    #[Override]
    #[Inject]
    public function setRenderer(#[Named('hal')]
    RenderInterface $renderer,)
    {
        return parent::setRenderer($renderer);
    }

    /** The homepage expands goNotice with each notice's noticeId, relative to this feed's URL. */
    #[Embed(rel: '_self', src: 'app://self/notice-feed')]
    public function onGet(): static
    {
        $this->headers['Access-Control-Allow-Origin'] = '*';
        $this->body['_links']['goNotice'] = ['href' => '/notice{?noticeId}', 'templated' => true];

        return $this;
    }

    /** The preflight of a cross-site read that revalidates with If-None-Match. */
    public function onOptions(): static
    {
        $this->headers['Allow'] = 'GET, OPTIONS';
        $this->headers['Access-Control-Allow-Origin'] = '*';
        $this->headers['Access-Control-Allow-Methods'] = 'GET, OPTIONS';
        $this->headers['Access-Control-Allow-Headers'] = 'If-None-Match';
        $this->body = [];

        return $this;
    }
}
