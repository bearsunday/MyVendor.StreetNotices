<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Query\NoticeCommandInterface;

/** Deleting a notice that is already gone answers the same: the notice is not there. */
class NoticeDelete extends ResourceObject
{
    public function __construct(
        private readonly NoticeCommandInterface $noticeCmd,
    ) {
    }

    public function onDelete(string $noticeId): static
    {
        $this->noticeCmd->delete($noticeId);
        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = '/office-notices';
        $this->body = [];

        return $this;
    }
}
