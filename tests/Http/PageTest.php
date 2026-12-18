<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use MyVendor\StreetNotices\Fake\FakeCsrfToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function copy;
use function dirname;
use function is_dir;
use function mkdir;
use function str_repeat;
use function strlen;
use function substr;

/**
 * What the pages show that a story row does not check: the sentence and the link back on a refused request, the date
 * in Japan, the body as plain text, and the first page.
 */
final class PageTest extends TestCase
{
    private const string YEAR_END = 'd6661879-41d2-44d6-914a-55cab857ed74';
    private const string BAD_INPUT = '題名と本文を入れてください。題名は 50 文字まで、本文は 1,000 文字までです';
    private const string NO_NOTICE = 'そのお知らせは見つかりません';
    private const string NO_SHOP = 'そのお店は見つかりません';
    private const string NO_PAGE = 'そのページは見つかりません';
    private const string FORBIDDEN = 'この操作はできませんでした。画面を開き直して、もう一度お試しください';
    private const string NOTICE_LIST = 'href="/notices"';
    private const string OFFICE_LIST = 'href="/office-notices"';
    private const string SERVER_DETAIL = '#\.php|/vendor/|vnd\.error#';

    private static ResourceInterface $resource;

    public static function setUpBeforeClass(): void
    {
        $root = dirname(__DIR__, 2);
        copy($root . '/var/db/test.sqlite3', $root . '/var/db/html.sqlite3');
        $logDir = __DIR__ . '/log';
        if (! is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        self::$resource = HttpResource::create(__DIR__ . '/html-index.php', $logDir . '/page.log', ['Sec-Fetch-Site' => 'same-origin']);
    }

    /** @return array<string, array{string, string, array<string, mixed>, int, string, string}> */
    public static function refusals(): array
    {
        $token = ['_csrf_token' => FakeCsrfToken::TOKEN];

        return [
            'empty title' => ['post', '/office-notices', $token + ['title' => '', 'body' => '本文'], 400, self::BAD_INPUT, self::OFFICE_LIST],
            'title of spaces' => ['post', '/office-notices', $token + ['title' => '   ', 'body' => '本文'], 400, self::BAD_INPUT, self::OFFICE_LIST],
            'body of 1,001 characters on edit' => ['post', '/notice-edit', $token + ['noticeId' => self::YEAR_END, 'title' => '題名', 'body' => str_repeat('本', 1001)], 400, self::BAD_INPUT, self::OFFICE_LIST],
            'no field at all' => ['post', '/office-notices', [], 400, self::BAD_INPUT, self::OFFICE_LIST],
            'shops not sent as a list' => ['post', '/office-notices', $token + ['title' => '題名', 'body' => '本文', 'shopIds' => 'abc'], 400, self::BAD_INPUT, self::OFFICE_LIST],
            'no token' => ['post', '/notice-delete', ['noticeId' => self::YEAR_END], 403, self::FORBIDDEN, self::OFFICE_LIST],
            'shop that does not exist' => ['post', '/office-notices', $token + ['title' => '題名', 'body' => '本文', 'shopIds' => ['99']], 400, self::NO_SHOP, self::OFFICE_LIST],
            'editing a notice that is gone' => ['post', '/notice-edit', $token + ['noticeId' => 'no-such-notice', 'title' => '題名', 'body' => '本文'], 404, self::NO_NOTICE, self::OFFICE_LIST],
            'notice that is gone' => ['get', '/notice', ['noticeId' => 'no-such-notice'], 404, self::NO_NOTICE, self::NOTICE_LIST],
            'notice that is gone, for the office' => ['get', '/office-notice', ['noticeId' => 'no-such-notice'], 404, self::NO_NOTICE, self::OFFICE_LIST],
            'shop that does not exist, by its page' => ['get', '/shop', ['shopId' => '99'], 404, self::NO_SHOP, self::NOTICE_LIST],
            'shop number in letters' => ['get', '/shop', ['shopId' => 'abc'], 400, self::NO_PAGE, self::NOTICE_LIST],
            'page number in letters, for the office' => ['get', '/office-notices', ['page' => 'abc'], 400, self::NO_PAGE, self::OFFICE_LIST],
            'unknown page' => ['get', '/no-such-page', [], 404, self::NO_PAGE, self::NOTICE_LIST],
        ];
    }

    /** @param array<string, mixed> $query */
    #[DataProvider('refusals')]
    public function testRefusalShowsTheSentenceAndTheLinkBack(string $method, string $path, array $query, int $code, string $sentence, string $link): void
    {
        $ro = $method === 'post' ? self::$resource->post($path, $query) : self::$resource->get($path, $query);

        $this->assertSame($code, $ro->code);
        $this->assertStringContainsString($sentence, (string) $ro->view);
        $this->assertStringContainsString($link, (string) $ro->view);
        $this->assertDoesNotMatchRegularExpression(self::SERVER_DETAIL, (string) $ro->view);
    }

    public function testTheAppOpensOnTheNoticeList(): void
    {
        $ro = self::$resource->get('/');

        $this->assertSame(303, $ro->code);
        $this->assertSame('/notices', $ro->headers['Location']);
    }

    public function testTheListShowsTheDateInJapan(): void
    {
        $view = (string) self::$resource->get('/notices')->view;

        $this->assertStringContainsString('<time class="postedAt" datetime="2026-12-10T23:00:00Z">2026年12月11日</time>', $view);
    }

    public function testTheBodyIsPlainTextWithItsLineBreaks(): void
    {
        $posted = self::$resource->post('/office-notices', [
            '_csrf_token' => FakeCsrfToken::TOKEN,
            'title' => '<b>太字</b>',
            'body' => "1 行目 <script>\n2 行目",
        ]);
        $this->assertSame(303, $posted->code);

        $view = (string) self::$resource->get('/notice', ['noticeId' => $this->noticeIdOf($posted->headers['Location'])])->view;

        $this->assertStringContainsString('<h1 class="title">&lt;b&gt;太字&lt;/b&gt;</h1>', $view);
        $this->assertStringContainsString("<p class=\"body\">1 行目 &lt;script&gt;<br>\n2 行目</p>", $view);
    }

    private function noticeIdOf(string $location): string
    {
        $this->assertMatchesRegularExpression('#^/office-notice\?noticeId=[0-9a-f-]{36}$#', $location);

        return substr($location, strlen('/office-notice?noticeId='));
    }
}
