<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Story;

use Aura\Sql\ExtendedPdo;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function copy;
use function dirname;
use function is_file;

/**
 * Follows every story on the SQL of var/db/sql, on a copy of the test database for each story.
 *
 * Needs var/db/test.sqlite3 (`composer sqlite:test`). The tree is not compared: tests/Story/golden is the Fake run.
 */
final class PersistedStoryTest extends AbstractStoryTest
{
    private const string YEAR_END = 'd6661879-41d2-44d6-914a-55cab857ed74';

    private ExtendedPdo|null $pdo = null;

    #[Override]
    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        if (! is_file($dbDir . '/test.sqlite3')) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        copy($dbDir . '/test.sqlite3', $dbDir . '/persisted.sqlite3');
        $this->pdo = new ExtendedPdo('sqlite:' . $dbDir . '/persisted.sqlite3', null, null, [], ['PRAGMA foreign_keys = ON']);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->pdo = null;
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $this->assertNotNull($this->pdo);

        return StoryResource::create('MyVendor\StreetNotices', 'hal-api-app', [], new PersistedModule($this->pdo));
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        unset($meta);
        $this->assertEnd($this->resource()->get($uri), $code, $path, $body);
    }

    public function testDeletingANoticeDeletesItsLinksToShopsButNotTheShops(): void
    {
        $this->assertSame(303, $this->resource()->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END])->code);

        $this->assertSame(0, (int) $this->pdo?->fetchValue('SELECT COUNT(*) FROM notice_shops WHERE notice_id = :id', ['id' => self::YEAR_END]));
        $this->assertSame(8, (int) $this->pdo?->fetchValue('SELECT COUNT(*) FROM shops'));
    }

    /** @return iterable<string, array{list<int>}> */
    public static function shopIdsForAGoneNotice(): iterable
    {
        yield 'with shops' => [[1]];
        yield 'for the whole street' => [[]];
    }

    /** @param list<int> $shopIds */
    #[DataProvider('shopIdsForAGoneNotice')]
    public function testEditingANoticeGoneByTheTimeOfTheWriteIsNotFoundAndWritesNothing(array $shopIds): void
    {
        $this->assertSame(303, $this->resource()->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END])->code);
        $before = $this->rowCounts();

        $put = $this->resource()->put('app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => '年末年始の営業', 'body' => '本文', 'shopIds' => $shopIds]);

        $this->assertSame(404, $put->code);
        $this->assertSame($before, $this->rowCounts());
    }

    public function testTheDatabaseRefusesALinkToAShopThatDoesNotExist(): void
    {
        $this->expectException(PDOException::class);

        $this->pdo?->perform('INSERT INTO notice_shops (notice_id, shop_id) VALUES (:notice, 99)', ['notice' => self::YEAR_END]);
    }

    /** @return array{int, int} */
    private function rowCounts(): array
    {
        return [
            (int) $this->pdo?->fetchValue('SELECT COUNT(*) FROM notices'),
            (int) $this->pdo?->fetchValue('SELECT COUNT(*) FROM notice_shops'),
        ];
    }
}
