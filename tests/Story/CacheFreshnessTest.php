<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Story;

use BEAR\QueryRepository\QueryRepositoryInterface;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\StreetNotices\Injector;
use PHPUnit\Framework\TestCase;

use function array_column;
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
