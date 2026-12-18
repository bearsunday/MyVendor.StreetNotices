<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Input;

use Ray\InputQuery\Attribute\Input;

use function array_map;
use function array_unique;
use function array_values;

/** The fields of the form that posts or edits a notice. */
final readonly class NoticeInput
{
    /** @var list<int> */
    public array $shopIds;

    /** @param array<array-key, mixed> $shopIds The shops checked in the form, as the form sends them: strings */
    public function __construct(
        #[Input]
        public string $title,
        #[Input]
        public string $body,
        #[Input]
        array $shopIds = [],
    ) {
        $this->shopIds = array_values(array_unique(array_map(static fn (mixed $shopId): int => (int) $shopId, $shopIds)));
    }
}
