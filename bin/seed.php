<?php

declare(strict_types=1);

/**
 * Fills the migrated tables from var/fake/*.jsonl, the data FakeSqlQuery serves.
 *
 * Usage: php bin/seed.php
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$load = static fn (string $name): array => array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file(dirname(__DIR__) . '/var/fake/' . $name, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);

$shops = $load('shop.jsonl');
foreach ($shops as $row) {
    $conn->insert('shops', ['id' => $row['shopId'], 'name' => $row['shopName'], 'intro' => $row['shopIntro']]);
}

$notices = $load('notice.jsonl');
foreach ($notices as $row) {
    $conn->insert('notices', [
        'id' => $row['noticeId'],
        'title' => $row['title'],
        'body' => $row['body'],
        'posted_at' => (new DateTimeImmutable($row['postedAt']))->format('Y-m-d H:i:s'),
    ]);
}

$noticeShops = $load('noticeShop.jsonl');
foreach ($noticeShops as $row) {
    $conn->insert('notice_shops', ['notice_id' => $row['noticeId'], 'shop_id' => $row['shopId']]);
}

fwrite(STDOUT, sprintf("Seeded %d shops, %d notices and %d links to shops.\n", count($shops), count($notices), count($noticeShops)));
