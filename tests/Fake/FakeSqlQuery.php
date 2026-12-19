<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Fake;

use DateTimeInterface;
use MyVendor\StreetNotices\Entity\Notice;
use MyVendor\StreetNotices\Entity\NoticeShop;
use MyVendor\StreetNotices\Entity\Shop;
use MyVendor\StreetNotices\Factory\NoticeFactory;
use Override;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;

use function array_column;
use function array_filter;
use function array_is_list;
use function array_map;
use function array_slice;
use function array_values;
use function assert;
use function count;
use function dirname;
use function file;
use function in_array;
use function is_array;
use function json_decode;
use function strcmp;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/**
 * var/fake/shop.jsonl, notice.jsonl and noticeShop.jsonl as in-memory tables, answering each SQL id of var/db/sql.
 *
 * @psalm-type ShopRow = array{shopId: int, shopName: string, shopIntro: string}
 * @psalm-type NoticeRow = array{noticeId: string, title: string, body: string, postedAt: string}
 * @psalm-type NoticeShopRow = array{noticeId: string, shopId: int}
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    private const array WRITE_SQL_IDS = [
        'notice_add',
        'notice_update',
        'notice_delete',
        'notice_shop_clear',
        'notice_shop_link',
    ];

    private const string RFC3339_UTC = 'Y-m-d\TH:i:s\Z';

    /** @var list<ShopRow> */
    private array $shops;

    /** @var list<NoticeRow> */
    private array $notices;

    /** @var list<NoticeShopRow> */
    private array $noticeShops;

    public function __construct(
        private readonly NoticeFactory $noticeFactory,
    ) {
        $fakeDir = dirname(__DIR__, 2) . '/var/fake';
        $this->shops = $this->load($fakeDir . '/shop.jsonl');
        $this->notices = $this->load($fakeDir . '/notice.jsonl');
        $this->noticeShops = $this->load($fakeDir . '/noticeShop.jsonl');
    }

    /** @return list<array<string, mixed>> */
    private function load(string $path): array
    {
        return array_map(
            static function (string $line) use ($path): array {
                $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($row) || array_is_list($row)) {
                    throw new LogicException("FakeSqlQuery: a line of {$path} is not a JSON object: {$line}");
                }

                return $row;
            },
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array|object|null
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return null;
        }

        return match ($sqlId) {
            'notice_item' => $this->findNotice($values['noticeId']),
            'shop_item' => $this->findShop($values['shopId']),
            default => throw new LogicException("FakeSqlQuery: unknown row sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRowList(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return [];
        }

        return match ($sqlId) {
            'shop_list' => array_map(self::toShop(...), $this->shopsInOrder()),
            'notice_shop_list' => $this->noticeShopList($values['noticeIds']),
            'notice_id_list_by_shop' => array_map(
                static fn (array $link): array => ['noticeId' => $link['noticeId']],
                array_values(array_filter($this->noticeShops, static fn (array $link): bool => $link['shopId'] === $values['shopId'])),
            ),
            'notice_latest' => array_slice($this->noticeRows('notice_list', []), 0, $values['limit']),
            default => throw new LogicException("FakeSqlQuery: unknown row list sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function exec(string $sqlId, array $values = [], FetchInterface|null $fetch = null): void
    {
        $this->mutate($sqlId, $values);
    }

    /** {@inheritDoc} */
    #[Override]
    public function execPostQuery(string $sqlId, array $values, string $postQueryClass, FetchInterface|null $fetch = null): PostQueryInterface
    {
        if ($postQueryClass !== AffectedRows::class) {
            throw new LogicException("FakeSqlQuery: unknown post query class '{$postQueryClass}'");
        }

        return new AffectedRows($this->mutate($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getCount(string $sqlId, array $values): int
    {
        return count($this->noticeRows($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        return new FakePages($this->noticeRows($sqlId, $values), $perPage, $queryTemplate);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $values): int
    {
        switch ($sqlId) {
            case 'notice_add':
                $postedAt = $values['postedAt'];
                assert($postedAt instanceof DateTimeInterface);
                $this->notices[] = [
                    'noticeId' => $values['noticeId'],
                    'title' => $values['title'],
                    'body' => $values['body'],
                    'postedAt' => $postedAt->format(self::RFC3339_UTC),
                ];

                return 1;

            case 'notice_update':
                $affected = 0;
                foreach ($this->notices as $i => $notice) {
                    if ($notice['noticeId'] !== $values['noticeId']) {
                        continue;
                    }

                    $this->notices[$i] = ['title' => $values['title'], 'body' => $values['body']] + $notice;
                    $affected++;
                }

                return $affected;

            case 'notice_delete':
                $this->noticeShops = $this->reject($this->noticeShops, static fn (array $link): bool => $link['noticeId'] === $values['noticeId']);
                $before = count($this->notices);
                $this->notices = $this->reject($this->notices, static fn (array $notice): bool => $notice['noticeId'] === $values['noticeId']);

                return $before - count($this->notices);

            case 'notice_shop_clear':
                $before = count($this->noticeShops);
                $this->noticeShops = $this->reject($this->noticeShops, static fn (array $link): bool => $link['noticeId'] === $values['noticeId']);

                return $before - count($this->noticeShops);

            case 'notice_shop_link':
                $this->noticeShops[] = ['noticeId' => $values['noticeId'], 'shopId' => $values['shopId']];

                return 1;

            default:
                throw new LogicException("FakeSqlQuery: unknown write sqlId '{$sqlId}'");
        }
    }

    private function findNotice(string $noticeId): Notice|null
    {
        foreach ($this->notices as $notice) {
            if ($notice['noticeId'] === $noticeId) {
                return $this->noticeFactory->factory($notice['noticeId'], $notice['title'], $notice['body'], $notice['postedAt']);
            }
        }

        return null;
    }

    private function findShop(int $shopId): Shop|null
    {
        foreach ($this->shops as $shop) {
            if ($shop['shopId'] === $shopId) {
                return self::toShop($shop);
            }
        }

        return null;
    }

    /** @param ShopRow $shop */
    private static function toShop(array $shop): Shop
    {
        return new Shop($shop['shopId'], $shop['shopName'], $shop['shopIntro']);
    }

    /** @return list<ShopRow> */
    private function shopsInOrder(): array
    {
        $shops = $this->shops;
        usort($shops, static fn (array $a, array $b): int => $a['shopId'] <=> $b['shopId']);

        return $shops;
    }

    /**
     * notice_shop_list.sql: the shops of the notices, in shop order.
     *
     * @param list<string> $noticeIds
     *
     * @return list<NoticeShop>
     */
    private function noticeShopList(array $noticeIds): array
    {
        $names = array_column($this->shops, 'shopName', 'shopId');
        $links = array_values(array_filter($this->noticeShops, static fn (array $link): bool => in_array($link['noticeId'], $noticeIds, true)));
        usort($links, static fn (array $a, array $b): int => $a['shopId'] <=> $b['shopId'] ?: strcmp($a['noticeId'], $b['noticeId']));

        return array_map(static fn (array $link): NoticeShop => new NoticeShop($link['noticeId'], $link['shopId'], $names[$link['shopId']]), $links);
    }

    /**
     * The rows notice_list.sql and notice_list_by_shop.sql return, with the column names of the notices table: newest
     * first, then by ID as SQLite compares strings.
     *
     * @param array<string, mixed> $values
     *
     * @return list<array<string, mixed>>
     */
    private function noticeRows(string $sqlId, array $values): array
    {
        $notices = match ($sqlId) {
            'notice_list' => $this->notices,
            'notice_list_by_shop' => array_values(array_filter(
                $this->notices,
                fn (array $notice): bool => array_filter(
                    $this->noticeShops,
                    static fn (array $link): bool => $link['noticeId'] === $notice['noticeId'] && $link['shopId'] === $values['shopId'],
                ) !== [],
            )),
            default => throw new LogicException("FakeSqlQuery: unknown pages sqlId '{$sqlId}'"),
        };
        usort($notices, static fn (array $a, array $b): int => strcmp($b['postedAt'], $a['postedAt']) ?: strcmp($a['noticeId'], $b['noticeId']));

        return array_map(static fn (array $notice): array => [
            'id' => $notice['noticeId'],
            'title' => $notice['title'],
            'body' => $notice['body'],
            'posted_at' => $notice['postedAt'],
        ], $notices);
    }

    /**
     * @param list<T>           $rows
     * @param callable(T): bool $matches
     *
     * @return list<T>
     *
     * @template T
     */
    private function reject(array $rows, callable $matches): array
    {
        return array_values(array_filter($rows, static fn (array $row): bool => ! $matches($row)));
    }
}
