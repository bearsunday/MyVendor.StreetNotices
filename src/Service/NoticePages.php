<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Service;

use MyVendor\StreetNotices\Entity\Notice;
use MyVendor\StreetNotices\Entity\NoticeShop;
use MyVendor\StreetNotices\Factory\NoticeFactory;
use MyVendor\StreetNotices\Query\NoticeQueryInterface;
use MyVendor\StreetNotices\Query\NoticeShopQueryInterface;
use Ray\AuraSqlModule\Pagerfanta\Page;
use Ray\MediaQuery\PagesInterface;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

/** Pages of notices for the notice list, the office's list, a shop and the homepage feed, newest first. */
final readonly class NoticePages
{
    public const int PER_PAGE = 20;

    public function __construct(
        private NoticeQueryInterface $notice,
        private NoticeShopQueryInterface $noticeShop,
        private NoticeFactory $noticeFactory,
    ) {
    }

    /** Every notice with its shops. A page out of range shows the first or the last page. */
    public function all(int $page): NoticePage
    {
        [$page, $lastPage, $notices] = $this->page($this->notice->list(self::PER_PAGE), $page);

        return new NoticePage($page, $lastPage, $notices, $this->shopsByNotice($notices));
    }

    /** The newest notices with their shops, on one page with no next page. */
    public function latest(int $count): NoticePage
    {
        [, , $notices] = $this->page($this->notice->list($count), 1, $count);

        return new NoticePage(1, 1, $notices, $this->shopsByNotice($notices));
    }

    /** The notices the shop is in, without their shops. */
    public function ofShop(int $shopId, int $page): NoticePage
    {
        [$page, $lastPage, $notices] = $this->page($this->notice->listByShop($shopId, self::PER_PAGE), $page);

        return new NoticePage($page, $lastPage, $notices, []);
    }

    /** @return array{int, int, list<Notice>} */
    private function page(PagesInterface $pages, int $page, int $perPage = self::PER_PAGE): array
    {
        $lastPage = max(1, (int) ceil(count($pages) / $perPage));
        $page = min(max(1, $page), $lastPage);
        $noticePage = $pages[$page];
        assert($noticePage instanceof Page);
        /** @var list<array<string, mixed>> $rows */
        $rows = $noticePage->data;

        return [$page, $lastPage, $this->noticeFactory->fromRows($rows)];
    }

    /**
     * One query for the shops of every notice on the page.
     *
     * @param list<Notice> $notices
     *
     * @return array<string, list<NoticeShop>>
     */
    private function shopsByNotice(array $notices): array
    {
        if ($notices === []) {
            return [];
        }

        $shops = [];
        foreach ($this->noticeShop->list(array_map(static fn (Notice $notice): string => $notice->noticeId, $notices)) as $shop) {
            $shops[$shop->noticeId][] = $shop;
        }

        return $shops;
    }
}
