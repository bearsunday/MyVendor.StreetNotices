<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\Purge;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Service\NoticeWriterInterface;

/** Deleting a notice that is already gone answers the same: the notice is not there. */
class NoticeDelete extends ResourceObject
{
    public function __construct(
        private readonly NoticeWriterInterface $writer,
    ) {
    }

    #[Purge(uri: 'app://self/notices')]
    #[Purge(uri: 'app://self/notice-feed')]
    #[Purge(uri: 'app://self/notice?noticeId={noticeId}')]
    #[Purge(uri: 'app://self/shop?shopId={changedShopIds*}')]
    public function onDelete(string $noticeId): static
    {
        $formerShopIds = $this->writer->delete($noticeId);
        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = '/office-notices';
        $this->body = ['changedShopIds' => $formerShopIds];

        return $this;
    }
}
