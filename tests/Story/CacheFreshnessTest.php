<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Story;

use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_slice;
use function assert;
use function is_array;

/**
 * With the cache on, a write shows at once on every page the notice is or was on, and leaves the pages of other
 * shops cached. Each test reads the pages first, so a stale copy would be in the cache.
 */
final class CacheFreshnessTest extends TestCase
{
    private const string YEAR_END = 'd6661879-41d2-44d6-914a-55cab857ed74';
    private const string NEW_TITLE = '年末年始の営業';

    private ResourceInterface $resource;
    private QueryRepositoryInterface $repository;

    protected function setUp(): void
    {
        $injector = Injector::getOverrideInstance('test-hal-api-app', new CacheOnModule());
        $this->resource = $injector->getInstance(ResourceInterface::class);
        $this->repository = $injector->getInstance(QueryRepositoryInterface::class);
    }

    public function testMovingANoticeToOtherShopsShowsOnTheShopsItLeftAndJoined(): void
    {
        // YEAR_END is on shops 1, 2 and 3; shop 1 has a second page
        $this->get('app://self/notices');
        $this->get('app://self/notice-feed');
        $this->get('app://self/notice', ['noticeId' => self::YEAR_END]);
        $leftShopSecondPage = $this->get('app://self/shop', ['shopId' => 1, 'page' => 2]);
        $this->get('app://self/shop', ['shopId' => 2]);
        $leftShop = $this->get('app://self/shop', ['shopId' => 3]);
        $joinedShop = $this->get('app://self/shop', ['shopId' => 5]);
        $otherShop = $this->get('app://self/shop', ['shopId' => 4]);

        $put = $this->resource->put('app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [2, 5]]);
        $this->assertSame(303, $put->code);

        $this->assertNotNull($this->repository->get($otherShop->uri), 'a shop the notice was never on keeps its cache');
        $this->assertNull($this->repository->get($leftShopSecondPage->uri));
        $this->assertNull($this->repository->get($leftShop->uri));
        $this->assertNull($this->repository->get($joinedShop->uri));
        $this->assertSame(self::NEW_TITLE, $this->get('app://self/notices')['notices'][1]['title']);
        $this->assertSame(self::NEW_TITLE, $this->get('app://self/notice-feed')['notices'][1]['title']);
        $notice = $this->get('app://self/notice', ['noticeId' => self::YEAR_END]);
        $this->assertSame(self::NEW_TITLE, $notice['title']);
        $this->assertSame([2, 5], array_column($notice['shops'], 'shopId'));
        $this->assertCount(2, $this->get('app://self/shop', ['shopId' => 1, 'page' => 2])['notices']);
        $this->assertNotContains(self::YEAR_END, $this->noticeIdsOf(1));
        $this->assertNotContains(self::YEAR_END, $this->noticeIdsOf(3));
        $this->assertContains(self::NEW_TITLE, array_column($this->get('app://self/shop', ['shopId' => 2])['notices'], 'title'));
        $this->assertContains(self::YEAR_END, $this->noticeIdsOf(5));
    }

    public function testPostingShowsOnTheListsAndTheShop(): void
    {
        $lastOnFirstPage = $this->get('app://self/notices')['notices'][19]['noticeId'];
        $this->get('app://self/notices', ['page' => 2]);
        $this->get('app://self/notice-feed');
        $this->get('app://self/shop', ['shopId' => 6]);
        $otherShop = $this->get('app://self/shop', ['shopId' => 4]);

        $post = $this->resource->post('app://self/office-notices', ['title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [6]]);
        $this->assertSame(201, $post->code);

        $this->assertNotNull($this->repository->get($otherShop->uri));
        $this->assertSame(self::NEW_TITLE, $this->get('app://self/notices')['notices'][0]['title']);
        $this->assertSame($lastOnFirstPage, $this->get('app://self/notices', ['page' => 2])['notices'][0]['noticeId']);
        $this->assertSame(self::NEW_TITLE, $this->get('app://self/notice-feed')['notices'][0]['title']);
        $this->assertSame([self::NEW_TITLE], array_column($this->get('app://self/shop', ['shopId' => 6])['notices'], 'title'));
    }

    public function testDeletingRemovesTheNoticeFromEveryPage(): void
    {
        $this->get('app://self/notices');
        $this->get('app://self/notice-feed');
        $this->get('app://self/notice', ['noticeId' => self::YEAR_END]);
        $this->get('app://self/shop', ['shopId' => 3]);
        $otherShop = $this->get('app://self/shop', ['shopId' => 4]);

        $delete = $this->resource->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END]);
        $this->assertSame(303, $delete->code);

        $this->assertNotNull($this->repository->get($otherShop->uri));
        $this->assertNotContains(self::YEAR_END, array_column($this->get('app://self/notices')['notices'], 'noticeId'));
        $this->assertNotContains(self::YEAR_END, array_column($this->get('app://self/notice-feed')['notices'], 'noticeId'));
        $this->assertSame(404, $this->resource->get('app://self/notice', ['noticeId' => self::YEAR_END])->code);
        $this->assertNotContains(self::YEAR_END, $this->noticeIdsOf(3));
    }

    public function testDeletingANoticeThatIsGoneAgainIsStillSeeOther(): void
    {
        $this->resource->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END]);

        $this->assertSame(303, $this->resource->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END])->code);
    }

    public function testMovingRefreshesTheFirstPageOfTheShopItLeftAndTheSecondPageOfTheList(): void
    {
        // YEAR_END is first on shop 1; the first notice of shop 1's second page moves up when it leaves
        $firstOfSecondPage = $this->get('app://self/shop', ['shopId' => 1, 'page' => 2])['notices'][0]['noticeId'];
        $leftShop = $this->cached('app://self/shop', ['shopId' => 1]);
        $secondPage = $this->cached('app://self/notices', ['page' => 2]);
        $shops = $this->cached('app://self/shops');

        $put = $this->resource->put('app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [2, 5]]);
        $this->assertSame(303, $put->code);

        $this->assertNull($this->repository->get($leftShop->uri));
        $this->assertNull($this->repository->get($secondPage->uri));
        $this->assertNotNull($this->repository->get($shops->uri), 'a notice write leaves the list of shops cached');
        $this->assertNotContains(self::YEAR_END, $this->noticeIdsOf(1));
        $this->assertContains($firstOfSecondPage, $this->noticeIdsOf(1));
    }

    public function testPostingRefreshesTheSecondPagesOfTheShopAndTheList(): void
    {
        $lastOfShop = $this->get('app://self/shop', ['shopId' => 1])['notices'][19]['noticeId'];
        $lastOfList = $this->get('app://self/notices')['notices'][19]['noticeId'];
        $this->cached('app://self/shop', ['shopId' => 1, 'page' => 2]);
        $this->cached('app://self/notices', ['page' => 2]);
        $shops = $this->cached('app://self/shops');

        $post = $this->resource->post('app://self/office-notices', ['title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [1]]);
        $this->assertSame(201, $post->code);

        $this->assertSame($lastOfShop, $this->get('app://self/shop', ['shopId' => 1, 'page' => 2])['notices'][0]['noticeId']);
        $this->assertSame($lastOfList, $this->get('app://self/notices', ['page' => 2])['notices'][0]['noticeId']);
        $this->assertNotNull($this->repository->get($shops->uri));
    }

    public function testDeletingRefreshesTheSecondPagesOfTheShopAndTheList(): void
    {
        // YEAR_END is on the first page of both; deleting it pulls the first notice of each second page up
        $shopSecondPage = $this->cached('app://self/shop', ['shopId' => 1, 'page' => 2]);
        $listSecondPage = $this->cached('app://self/notices', ['page' => 2]);
        $shops = $this->cached('app://self/shops');

        $delete = $this->resource->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END]);
        $this->assertSame(303, $delete->code);

        $this->assertSame(
            array_slice(array_column($shopSecondPage['notices'], 'noticeId'), 1),
            array_column($this->get('app://self/shop', ['shopId' => 1, 'page' => 2])['notices'], 'noticeId'),
        );
        $this->assertSame($listSecondPage['notices'][1]['noticeId'], $this->get('app://self/notices', ['page' => 2])['notices'][0]['noticeId']);
        $this->assertNotNull($this->repository->get($shops->uri));
    }

    public function testPostingForTheWholeStreetLeavesEveryShopCached(): void
    {
        $shop = $this->cached('app://self/shop', ['shopId' => 1]);
        $list = $this->cached('app://self/notices');

        $post = $this->resource->post('app://self/office-notices', ['title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => []]);
        $this->assertSame(201, $post->code);

        $this->assertNotNull($this->repository->get($shop->uri));
        $this->assertNull($this->repository->get($list->uri));
        $this->assertSame(self::NEW_TITLE, $this->get('app://self/notices')['notices'][0]['title']);
    }

    public function testMovingANoticeToTheWholeStreetRefreshesOnlyTheShopsItLeft(): void
    {
        $leftShop = $this->cached('app://self/shop', ['shopId' => 3]);
        $otherShop = $this->cached('app://self/shop', ['shopId' => 4]);

        $put = $this->resource->put('app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => []]);
        $this->assertSame(303, $put->code);

        $this->assertNotNull($this->repository->get($otherShop->uri));
        $this->assertNull($this->repository->get($leftShop->uri));
        $this->assertNotContains(self::YEAR_END, $this->noticeIdsOf(3));
    }

    public function testEditingRefreshesTheFeedPageTheHomepageRevalidates(): void
    {
        $feed = $this->cached('page://self/notice-feed');
        $etag = $feed->headers['ETag'];

        $put = $this->resource->put('app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [1]]);
        $this->assertSame(303, $put->code);

        $this->assertNull($this->repository->get($feed->uri));
        $fresh = $this->get('page://self/notice-feed');
        $this->assertSame(self::NEW_TITLE, $fresh['notices'][1]['title']);
        $this->assertNotSame($etag, $fresh->headers['ETag']);
    }

    /** @return iterable<string, array{string}> */
    public static function otherSpellings(): iterable
    {
        yield 'snake case' => ['app://self/shop?shop_id=1'];
        yield 'leading zero' => ['app://self/shop?shopId=01'];
        yield 'leading zero on a defaulted page' => ['app://self/shop?shopId=1&page=02'];
        yield 'snake case of a notice' => ['app://self/notice?notice_id=' . self::YEAR_END];
        yield 'a parameter the resource does not take' => ['app://self/notice-feed?limit=5'];
    }

    /** A purge names the query as the arguments spell it, so a read cached under another spelling would never go. */
    #[DataProvider('otherSpellings')]
    public function testAReadInAnotherSpellingIsRefusedAndNotCached(string $uri): void
    {
        $ro = $this->resource->get($uri);

        $this->assertSame(400, $ro->code);
        $this->assertNull($this->repository->get($ro->uri));
    }

    /** @return iterable<string, array{string, string, array<string, mixed>, int}> */
    public static function failedWrites(): iterable
    {
        yield 'posting to a shop that does not exist' => ['post', 'app://self/office-notices', ['title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [99]], 400];
        yield 'editing for a shop that does not exist' => ['put', 'app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [99]], 400];
        yield 'editing a notice that does not exist' => ['put', 'app://self/notice-edit', ['noticeId' => '00000000-0000-4000-8000-000000000000', 'title' => self::NEW_TITLE, 'body' => '本文', 'shopIds' => [1]], 404];
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('failedWrites')]
    public function testAFailedWriteLeavesTheCache(string $method, string $uri, array $query, int $code): void
    {
        $cached = [
            $this->cached('app://self/notices'),
            $this->cached('app://self/notice-feed'),
            $this->cached('app://self/notice', ['noticeId' => self::YEAR_END]),
            $this->cached('app://self/shop', ['shopId' => 1]),
        ];

        $this->assertSame($code, $this->resource->{$method}($uri, $query)->code);

        foreach ($cached as $ro) {
            $this->assertNotNull($this->repository->get($ro->uri), (string) $ro->uri);
        }
    }

    /**
     * Reads and checks that the read was cached, so a later assertNull shows a purge.
     *
     * @param array<string, mixed> $query
     *
     * @return ResourceObject&array<string, mixed>
     */
    private function cached(string $uri, array $query = []): ResourceObject
    {
        $ro = $this->get($uri, $query);
        $this->assertNotNull($this->repository->get($ro->uri), (string) $ro->uri);

        return $ro;
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return ResourceObject&array<string, mixed>
     */
    private function get(string $uri, array $query = []): ResourceObject
    {
        $ro = $this->resource->get($uri, $query);
        $this->assertSame(200, $ro->code, $uri);
        assert(is_array($ro->body));

        return $ro;
    }

    /** @return list<string> */
    private function noticeIdsOf(int $shopId): array
    {
        return array_column($this->get('app://self/shop', ['shopId' => $shopId])['notices'], 'noticeId');
    }
}
