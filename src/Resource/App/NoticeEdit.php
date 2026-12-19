<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Resource\App;

use BEAR\RepositoryModule\Annotation\Purge;
use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Entity\Shop;
use MyVendor\StreetNotices\Input\NoticeInput;
use MyVendor\StreetNotices\Query\NoticeQueryInterface;
use MyVendor\StreetNotices\Query\ShopQueryInterface;
use MyVendor\StreetNotices\Service\NoticeWriterInterface;
use Ray\InputQuery\Attribute\Input;

use function array_diff;
use function array_map;
use function array_unique;
use function array_values;

/** Replaces the title, the body and the shops of a notice; the time it was posted stays. */
class NoticeEdit extends ResourceObject
{
    public function __construct(
        private readonly NoticeQueryInterface $notice,
        private readonly ShopQueryInterface $shop,
        private readonly NoticeWriterInterface $writer,
    ) {
    }

    #[Purge(uri: 'app://self/notices')]
    #[Purge(uri: 'app://self/notice-feed')]
    #[Purge(uri: 'app://self/notice?noticeId={noticeId}')]
    #[Purge(uri: 'app://self/shop?shopId={changedShopIds*}')]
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

        $formerShopIds = $this->writer->update($noticeId, $input);

        $this->code = Code::SEE_OTHER;
        $this->headers['Location'] = '/office-notice?noticeId=' . $noticeId;
        $this->body = ['changedShopIds' => array_values(array_unique([...$formerShopIds, ...$input->shopIds]))];

        return $this;
    }
}
