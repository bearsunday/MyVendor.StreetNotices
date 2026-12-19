<?php

declare(strict_types=1);

/**
 * Observes var/fake/ (tables *.jsonl, samples *.json) and writes one response schema per ALPS state to var/json_schema/.
 * String lengths and integer minimums come from the data; format, pattern and the page size are declared here.
 */

$fake = dirname(__DIR__) . '/var/fake';
$out = dirname(__DIR__) . '/var/json_schema';
@mkdir($out, 0755, true);

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const UUID = '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$';
const PER_PAGE = 20;
const FEED_SIZE = 10;

function ceilToNice(int $n): int
{
    foreach ([50, 100, 200, 500, 1000] as $boundary) {
        if ($n <= $boundary) {
            return $boundary;
        }
    }

    return (int) (ceil($n * 1.5 / 1000) * 1000);
}

/** @return list<int> */
function lengths(array $rows, string $key): array
{
    return array_map(static fn ($v): int => mb_strlen((string) $v), array_column($rows, $key));
}

function str(array $rows, string $key, string $description): array
{
    $lengths = lengths($rows, $key);

    return [
        'type' => 'string',
        'description' => $description,
        // The shortest value seen says only that the field is never empty; the lower bound an input schema allows is 1
        'minLength' => min(1, min($lengths)),
        'maxLength' => ceilToNice(max($lengths)),
    ];
}

function id(array $rows, string $key, string $description): array
{
    return ['type' => 'integer', 'description' => $description, 'minimum' => min(array_column($rows, $key))];
}

$loadTable = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($fake . '/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);
$shops = $loadTable('shop.jsonl');
$notices = $loadTable('notice.jsonl');

$noticeId = ['type' => 'string', 'description' => 'Notice ID', 'pattern' => UUID];
$title = str($notices, 'title', 'Title');
$body = str($notices, 'body', 'Body: plain text, line breaks kept');
$postedAt = ['type' => 'string', 'description' => 'Time the notice was posted, in UTC; editing does not change it', 'format' => 'date-time'];
$shopId = id($shops, 'shopId', 'Shop ID');
$shopName = str($shops, 'shopName', 'Shop name');
$shopIntro = str($shops, 'shopIntro', 'Shop introduction');
$page = ['type' => 'integer', 'description' => 'Page number', 'minimum' => 1];
$lastPage = ['type' => 'integer', 'description' => 'Last page number; 1 when there is nothing', 'minimum' => 1];
$shopRef = [
    'type' => 'object',
    'required' => ['shopId', 'shopName'],
    'properties' => ['shopId' => $shopId, 'shopName' => $shopName],
];
$shopsOfNotice = [
    'type' => 'array',
    'description' => 'Shops the notice is for, in shop order; empty for a notice to the whole street',
    'items' => $shopRef,
];
$allShops = ['type' => 'array', 'description' => 'Every shop, in shop order, to choose from in the form', 'items' => $shopRef];
$noticeSummaries = [
    'type' => 'array',
    'description' => 'Newest first',
    'maxItems' => PER_PAGE,
    'items' => [
        'type' => 'object',
        'required' => ['noticeId', 'title', 'postedAt', 'shops'],
        'properties' => ['noticeId' => $noticeId, 'title' => $title, 'postedAt' => $postedAt, 'shops' => $shopsOfNotice],
    ],
];

$schemas = [
    'noticeList.json' => [
        '$schema' => DRAFT,
        'title' => 'NoticeList',
        'description' => 'Every notice with its shops, newest first, ' . PER_PAGE . ' a page.',
        'type' => 'object',
        'required' => ['page', 'lastPage', 'notices'],
        'properties' => ['page' => $page, 'lastPage' => $lastPage, 'notices' => $noticeSummaries],
    ],
    'noticeFeed.json' => [
        '$schema' => DRAFT,
        'title' => 'NoticeFeed',
        'description' => 'The ' . FEED_SIZE . ' newest notices with their shops, for the shopping street website. No body, no pages.',
        'type' => 'object',
        'required' => ['notices'],
        'properties' => ['notices' => ['maxItems' => FEED_SIZE] + $noticeSummaries],
    ],
    'notice.json' => [
        '$schema' => DRAFT,
        'title' => 'Notice',
        'type' => 'object',
        'required' => ['noticeId', 'title', 'body', 'postedAt', 'shops'],
        'properties' => ['noticeId' => $noticeId, 'title' => $title, 'body' => $body, 'postedAt' => $postedAt, 'shops' => $shopsOfNotice],
    ],
    'shopList.json' => [
        '$schema' => DRAFT,
        'title' => 'ShopList',
        'description' => 'Every shop in shop order, on one page.',
        'type' => 'object',
        'required' => ['shops'],
        'properties' => [
            'shops' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'required' => ['shopId', 'shopName', 'shopIntro'],
                    'properties' => ['shopId' => $shopId, 'shopName' => $shopName, 'shopIntro' => $shopIntro],
                ],
            ],
        ],
    ],
    'shop.json' => [
        '$schema' => DRAFT,
        'title' => 'Shop',
        'description' => 'One shop and the notices it is in, newest first, ' . PER_PAGE . ' a page. Notices to the whole street are not here.',
        'type' => 'object',
        'required' => ['shopId', 'shopName', 'shopIntro', 'page', 'lastPage', 'notices'],
        'properties' => [
            'shopId' => $shopId,
            'shopName' => $shopName,
            'shopIntro' => $shopIntro,
            'page' => $page,
            'lastPage' => $lastPage,
            'notices' => [
                'type' => 'array',
                'description' => 'Newest first',
                'maxItems' => PER_PAGE,
                'items' => [
                    'type' => 'object',
                    'required' => ['noticeId', 'title', 'postedAt'],
                    'properties' => ['noticeId' => $noticeId, 'title' => $title, 'postedAt' => $postedAt],
                ],
            ],
        ],
    ],
    'officeNoticeList.json' => [
        '$schema' => DRAFT,
        'title' => 'OfficeNoticeList',
        'description' => 'The notices of NoticeList, and the shops for the form that posts a notice.',
        'type' => 'object',
        'required' => ['page', 'lastPage', 'notices', 'shops'],
        'properties' => ['page' => $page, 'lastPage' => $lastPage, 'notices' => $noticeSummaries, 'shops' => $allShops],
    ],
    'officeNotice.json' => [
        '$schema' => DRAFT,
        'title' => 'OfficeNotice',
        'description' => 'One notice for the office: the form that edits it starts with its values.',
        'type' => 'object',
        'required' => ['noticeId', 'title', 'body', 'postedAt', 'shopIds', 'shops'],
        'properties' => [
            'noticeId' => $noticeId,
            'title' => $title,
            'body' => $body,
            'postedAt' => $postedAt,
            'shopIds' => ['type' => 'array', 'description' => 'Shops the notice is for; empty for the whole street', 'uniqueItems' => true, 'items' => $shopId],
            'shops' => $allShops,
        ],
    ],
];

foreach ($schemas as $name => $schema) {
    file_put_contents($out . '/' . $name, json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    echo "$name\n";
}

$obs = "# Fake data observations\n\n";
foreach (['shop' => [$shops, ['shopName', 'shopIntro']], 'notice' => [$notices, ['title', 'body', 'postedAt']]] as $label => [$rows, $keys]) {
    $obs .= "## $label (" . count($rows) . " rows)\n";
    foreach ($keys as $key) {
        $lengths = lengths($rows, $key);
        $obs .= sprintf("- `%s`: min_len=%d max_len=%d\n", $key, min($lengths), max($lengths));
    }

    $obs .= "\n";
}

file_put_contents($fake . '/observations.md', $obs);
