<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Rule;

use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\Exception\JsonSchemaRequestException;
use BEAR\Resource\ResourceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/**
 * Rules of stories.md that a story row cannot carry: a refused input throws instead of answering, and a second delete
 * starts from a page that offers no delete form. Each test starts from the data of var/fake.
 */
final class InputRulesTest extends TestCase
{
    private const string YEAR_END = 'd6661879-41d2-44d6-914a-55cab857ed74';

    private ResourceInterface $resource;

    protected function setUp(): void
    {
        $this->resource = StoryResource::create('MyVendor\StreetNotices', 'test-hal-api-app');
    }

    /** @return array<string, array{string, string}> */
    public static function refusedInputs(): array
    {
        return [
            'empty title' => ['', '本文'],
            'title of spaces' => ['　 ', '本文'],
            'title of 51 characters' => [str_repeat('題', 51), '本文'],
            'empty body' => ['題名', ''],
            'body of line breaks' => ['題名', "\n\n"],
            'body of 1,001 characters' => ['題名', str_repeat('本', 1001)],
        ];
    }

    #[DataProvider('refusedInputs')]
    public function testPostingNeedsTitleAndBodyWithinTheirLengths(string $title, string $body): void
    {
        $this->expectException(JsonSchemaRequestException::class);
        $this->expectExceptionCode(400);

        $this->resource->post('app://self/office-notices', ['title' => $title, 'body' => $body]);
    }

    #[DataProvider('refusedInputs')]
    public function testEditingKeepsTheRulesOfPosting(string $title, string $body): void
    {
        $this->expectException(JsonSchemaRequestException::class);
        $this->expectExceptionCode(400);

        $this->resource->put('app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => $title, 'body' => $body]);
    }

    public function testTitleOf50AndBodyOf1000CharactersArePosted(): void
    {
        $ro = $this->resource->post('app://self/office-notices', ['title' => str_repeat('題', 50), 'body' => str_repeat('本', 1000)]);

        $this->assertSame(201, $ro->code);
    }

    public function testANoticeThatIsGoneCannotBeEdited(): void
    {
        $ro = $this->resource->put('app://self/notice-edit', ['noticeId' => 'no-such-notice', 'title' => '題名', 'body' => '本文']);

        $this->assertSame(404, $ro->code);
    }

    public function testEditingWithAShopThatDoesNotExistIsRefused(): void
    {
        $ro = $this->resource->put('app://self/notice-edit', ['noticeId' => self::YEAR_END, 'title' => '題名', 'body' => '本文', 'shopIds' => ['1', '99']]);

        $this->assertSame(400, $ro->code);
        $this->assertSame(['1', '2', '3'], $this->shopIdsOfYearEnd());
    }

    public function testDeletingADeletedNoticeAgainAnswersTheSame(): void
    {
        $first = $this->resource->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END]);
        $second = $this->resource->delete('app://self/notice-delete', ['noticeId' => self::YEAR_END]);

        $this->assertSame([303, '/office-notices'], [$first->code, $first->headers['Location']]);
        $this->assertSame([303, '/office-notices'], [$second->code, $second->headers['Location']]);
        $this->assertSame(404, $this->resource->get('app://self/notice', ['noticeId' => self::YEAR_END])->code);
    }

    /** @return list<string> */
    private function shopIdsOfYearEnd(): array
    {
        $body = $this->resource->get('app://self/office-notice', ['noticeId' => self::YEAR_END])->body;
        $shopIds = [];
        foreach ((array) ($body['shopIds'] ?? []) as $shopId) {
            $shopIds[] = (string) $shopId;
        }

        return $shopIds;
    }
}
