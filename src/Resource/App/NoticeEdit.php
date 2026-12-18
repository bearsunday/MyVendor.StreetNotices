<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\Shop;
use MyVendor\StreetNotices\Input\NoticeInput;
use MyVendor\StreetNotices\Query\NoticeCommandInterface;
use MyVendor\StreetNotices\Query\NoticeQueryInterface;
use MyVendor\StreetNotices\Query\NoticeShopCommandInterface;
use MyVendor\StreetNotices\Query\ShopQueryInterface;
use Ray\AuraSqlModule\Annotation\Transactional;
use Ray\InputQuery\Attribute\Input;

use function array_diff;
use function array_map;

/** Replaces the title, the body and the shops of a notice; the time it was posted stays. */
class NoticeEdit extends ResourceObject
{
    public function __construct(
        private readonly NoticeQueryInterface $notice,
        private readonly ShopQueryInterface $shop,
        private readonly NoticeCommandInterface $noticeCmd,
        private readonly NoticeShopCommandInterface $noticeShopCmd,
    ) {
    }

    #[Transactional]
    #[JsonSchema(params: 'notice_update.json')]
    public function onPut(string $noticeId, #[Input]
    NoticeInput $input,): static
    {
        if ($this->notice->item($noticeId) === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Notice not found', 'noticeId' => $noticeId];

            return $this;
        }

        if (array_diff($input->shopIds, array_map(static fn (Shop $shop): int => $shop->shopId, $this->shop->list())) !== []) {
            $this->code = Code::BAD_REQUEST;
            $this->body = ['message' => 'Shop not found', 'shopIds' => $input->shopIds];

            return $this;
        }

        $this->noticeCmd->update($noticeId, $input->title, $input->body);
        $this->noticeShopCmd->clear($noticeId);
        foreach ($input->shopIds as $shopId) {
            $this->noticeShopCmd->link($noticeId, $shopId);
        }

        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = '/office-notice?noticeId=' . $noticeId;
        $this->body = [];

        return $this;
    }
}
