<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Renderer;

use BEAR\Csrf\Html\CsrfHiddenInput;
use DateTimeImmutable;
use DateTimeZone;
use Qiq\Helper\Html\HtmlHelpers;

use function htmlspecialchars;
use function nl2br;

use const ENT_QUOTES;

/** Qiq's HTML helpers plus the CSRF field and the formats the templates share. */
final class StreetNoticesHelpers extends HtmlHelpers
{
    private const string JAPAN = 'Asia/Tokyo';

    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    /** `2026-12-10T23:00:00Z` as `2026年12月11日`, the date in Japan. */
    public function japanDate(string $utc): string
    {
        return (new DateTimeImmutable($utc))->setTimezone(new DateTimeZone(self::JAPAN))->format('Y年n月j日');
    }

    /** Plain text with its line breaks kept, escaped: emit it raw. */
    public function lines(string $text): string
    {
        return nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'), false);
    }
}
