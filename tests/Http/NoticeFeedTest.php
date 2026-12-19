<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use MyVendor\StreetNotices\Injector;
use PDO;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function copy;
use function dirname;
use function is_array;
use function is_dir;
use function json_decode;
use function mkdir;
use function uri_template;

use const JSON_THROW_ON_ERROR;

/** The notice feed as the shopping street's homepage reads it: from another site, over the HTML app. */
final class NoticeFeedTest extends TestCase
{
    private const string YEAR_END = 'd6661879-41d2-44d6-914a-55cab857ed74';

    private ResourceInterface $resource;
    private string $db;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 2);
        $this->db = $root . '/var/db/html.sqlite3';
        copy($root . '/var/db/test.sqlite3', $this->db);
        $logDir = __DIR__ . '/log';
        if (! is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        $this->resource = HttpResource::create(__DIR__ . '/html-index.php', $logDir . '/notice-feed.log', ['Sec-Fetch-Site' => 'cross-site']);
    }

    public function testAnotherSiteReadsTheNewestTenWithoutTheirBody(): void
    {
        $ro = $this->resource->get('/notice-feed');

        $this->assertSame(200, $ro->code);
        $this->assertSame('*', $ro->headers['Access-Control-Allow-Origin']);
        $this->assertSame('application/hal+json', $ro->headers['Content-Type']);
        $feed = $this->decode((string) $ro->view);
        $this->assertCount(10, $feed['notices']);
        $this->assertSame(['noticeId', 'title', 'postedAt', 'shops'], array_keys($feed['notices'][0]));
    }

    public function testTheHomepageRevalidatesBeforeEachUse(): void
    {
        $ro = $this->resource->get('/notice-feed');

        $this->assertArrayHasKey('ETag', $ro->headers);
        $this->assertSame('max-age=0', $ro->headers['Cache-Control']);
    }

    public function testAnotherSiteMayAskBeforeReading(): void
    {
        $ro = Injector::getInstance('test-hal-app')->getInstance(ResourceInterface::class)->options('page://self/notice-feed');

        $this->assertSame(200, $ro->code);
        $this->assertSame('*', $ro->headers['Access-Control-Allow-Origin']);
        $this->assertSame('If-None-Match', $ro->headers['Access-Control-Allow-Headers']);
    }

    public function testTheLinkOpensTheNoticeForShoppers(): void
    {
        $feed = $this->decode((string) $this->resource->get('/notice-feed')->view);
        $goNotice = $feed['_links']['goNotice'];
        $this->assertTrue($goNotice['templated']);

        $href = uri_template($goNotice['href'], ['noticeId' => self::YEAR_END]);
        $notice = HttpResource::create(__DIR__ . '/html-index.php', __DIR__ . '/log/notice-feed.log', ['Sec-Fetch-Site' => 'same-origin'])->get($href);

        $this->assertSame(200, $notice->code);
        $this->assertStringContainsString('<h1 class="title">年末年始のお休み</h1>', (string) $notice->view);
    }

    public function testNoNoticeMakesAnEmptyFeed(): void
    {
        $pdo = new PDO('sqlite:' . $this->db);
        $pdo->exec('DELETE FROM notice_shops');
        $pdo->exec('DELETE FROM notices');

        $ro = $this->resource->get('/notice-feed');

        $this->assertSame(200, $ro->code);
        $this->assertSame([], $this->decode((string) $ro->view)['notices']);
    }

    /** @return array<string, mixed> */
    private function decode(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue(is_array($decoded));

        return $decoded;
    }
}
