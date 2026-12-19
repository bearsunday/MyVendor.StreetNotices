<?php

declare(strict_types=1);

/**
 * Generates var/fake/: the tables (*.jsonl, rows of the database) and one response sample per schema (*.json).
 * Deterministic: mt_srand(42) and a fixed "now". Times are written in Japan time and stored in UTC.
 */

mt_srand(42);

const NOW = '2026-12-15 10:00';
const PER_PAGE = 20;
const FEED_SIZE = 10;

$out = dirname(__DIR__) . '/var/fake';
@mkdir($out, 0755, true);

$uuid = static fn (): string => sprintf(
    '%04x%04x-%04x-4%03x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff),
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
);
$utc = static fn (string $japanTime): string => gmdate('Y-m-d\TH:i:s\Z', (int) strtotime($japanTime . ' +0900'));

// -------- Shops, in street order --------
$shops = [
    ['shopId' => 1, 'shopName' => '八百屋 みどり屋', 'shopIntro' => '朝どれの野菜と果物を並べています。'],
    ['shopId' => 2, 'shopName' => '鮮魚 魚吉', 'shopIntro' => '港から毎朝仕入れる魚の店です。'],
    ['shopId' => 3, 'shopName' => '精肉 ミートたなか', 'shopIntro' => 'コロッケとメンチカツが評判です。'],
    ['shopId' => 4, 'shopName' => '和菓子 こばやし', 'shopIntro' => '季節の和菓子とお赤飯の店です。'],
    ['shopId' => 5, 'shopName' => 'パン工房 こむぎ', 'shopIntro' => '朝 7 時から焼きたてを出しています。'],
    ['shopId' => 6, 'shopName' => 'ひだまり書店', 'shopIntro' => '雑誌と絵本がそろう町の本屋です。'],
    ['shopId' => 7, 'shopName' => '喫茶 ほたる', 'shopIntro' => '自家焙煎のコーヒーと手作りケーキの店です。'],
    ['shopId' => 8, 'shopName' => 'クリーニング 白鳥', 'shopIntro' => '朝に出せば夕方に仕上がります。'],
];
$shopName = array_column($shops, 'shopName', 'shopId');

// -------- Notices: [title, body, posted at (Japan time), shop ids] --------
$defs = [
    ['歳末大売り出し', "12月19日（土）から12月27日（日）まで、商店街の歳末大売り出しを開きます。\n500円のお買い上げごとに、福引き券を1枚お渡しします。", '2026-12-14 18:30', []],
    ['年末年始のお休み', "12月31日（木）から1月3日（日）まで、お休みします。\n1月4日（月）から、いつもどおり開けます。", '2026-12-14 09:00', [1, 2, 3]],
    ['クリスマスケーキのご予約', "12月20日（日）まで、クリスマスケーキのご予約を受け付けます。\n店頭か電話でお申し込みください。", '2026-12-12 10:00', [5, 7]],
    ['臨時休業のお知らせ', '12月16日（水）は、仕入れのためお休みします。', '2026-12-10 15:00', [2]],
    ['お正月の和菓子のご予約', '花びら餅と紅白まんじゅうのご予約を、12月28日（月）まで受け付けます。', '2026-12-08 11:00', [4]],
    ['駐輪場の工事', "12月7日（月）から12月11日（金）まで、商店街の駐輪場を工事します。\n期間中は、東口の臨時駐輪場をお使いください。", '2026-12-05 10:00', []],
    ['コロッケの日', '毎月3日はコロッケの日です。1個80円でお出しします。', '2026-12-02 17:00', [3]],
    ['秋の大感謝祭', "11月21日（土）と22日（日）は、5つのお店で秋の大感謝祭を開きます。\nお買い上げの方に、お菓子を差し上げます。", '2026-11-15 10:00', [1, 2, 3, 4, 5]],
    ['定休日が変わります', '10月から、定休日を火曜日から水曜日に変えます。', '2026-09-25 14:00', [7]],
    ['商店街のお知らせを始めました', "チラシに代えて、このページでセールやお休みをお知らせします。\nお店の一覧から、お店ごとのお知らせも見られます。", '2026-07-01 09:00', []],
    // Boundary row: the longest title and body
    [str_repeat('長', 50), str_repeat('あ', 1000), '2026-07-02 09:00', []],
];

// Every Friday the greengrocer posts its special, so its shop page has more than one page.
$produce = [12 => '白菜とみかん', 11 => '大根とりんご', 10 => 'さつまいもと柿', 9 => 'なすとぶどう', 8 => 'とうもろこしと桃', 7 => 'きゅうりとすいか'];
for ($week = 0; $week < 21; $week++) {
    $day = date('Y-m-d', (int) strtotime("2026-12-11 -{$week} weeks"));
    $defs[] = ['金曜の特売', $produce[(int) date('n', (int) strtotime($day))] . "がお買い得です。\n朝 9 時から、売り切れまで。", $day . ' 08:00', [1]];
}

$notices = [];
$noticeShops = [];
foreach ($defs as [$title, $body, $postedAt, $shopIds]) {
    $noticeId = $uuid();
    $notices[] = ['noticeId' => $noticeId, 'title' => $title, 'body' => $body, 'postedAt' => $utc($postedAt)];
    foreach ($shopIds as $shopId) {
        $noticeShops[] = ['noticeId' => $noticeId, 'shopId' => $shopId];
    }
}

// -------- Samples --------
$newestFirst = static function (array $rows): array {
    usort($rows, static fn (array $a, array $b): int => [$b['postedAt'], $a['noticeId']] <=> [$a['postedAt'], $b['noticeId']]);

    return $rows;
};
$shopsOf = static fn (string $noticeId): array => array_map(
    static fn (array $link): array => ['shopId' => $link['shopId'], 'shopName' => $shopName[$link['shopId']]],
    array_values(array_filter($noticeShops, static fn (array $link): bool => $link['noticeId'] === $noticeId)),
);
$lastPage = static fn (array $rows): int => max(1, (int) ceil(count($rows) / PER_PAGE));
$summary = static fn (array $n): array => ['noticeId' => $n['noticeId'], 'title' => $n['title'], 'postedAt' => $n['postedAt'], 'shops' => $shopsOf($n['noticeId'])];
$shopChoices = array_map(static fn (array $s): array => ['shopId' => $s['shopId'], 'shopName' => $s['shopName']], $shops);

$sorted = $newestFirst($notices);
$noticeList = ['page' => 1, 'lastPage' => $lastPage($sorted), 'notices' => array_map($summary, array_slice($sorted, 0, PER_PAGE))];
$officeNoticeList = $noticeList + ['shops' => $shopChoices];
$noticeFeed = ['notices' => array_map($summary, array_slice($sorted, 0, FEED_SIZE))];

$shown = array_values(array_filter($notices, static fn (array $n): bool => $n['title'] === '年末年始のお休み'))[0];
$notice = $shown + ['shops' => $shopsOf($shown['noticeId'])];
$officeNotice = $shown + ['shopIds' => array_column($shopsOf($shown['noticeId']), 'shopId'), 'shops' => $shopChoices];
$noticeRef = ['noticeId' => $shown['noticeId']];

$shopList = ['shops' => $shops];

$greengrocer = $shops[0];
$ofShop = $newestFirst(array_values(array_filter(
    $notices,
    static fn (array $n): bool => in_array($greengrocer['shopId'], array_column($shopsOf($n['noticeId']), 'shopId'), true),
)));
$shop = $greengrocer + [
    'page' => 1,
    'lastPage' => $lastPage($ofShop),
    'notices' => array_map(static fn (array $n): array => ['noticeId' => $n['noticeId'], 'title' => $n['title'], 'postedAt' => $n['postedAt']], array_slice($ofShop, 0, PER_PAGE)),
];

$write = static function (string $file, mixed $data) use ($out): void {
    file_put_contents($out . '/' . $file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
};
$writeTable = static function (string $file, array $rows) use ($out): void {
    $lines = '';
    foreach ($rows as $row) {
        $lines .= json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    }

    file_put_contents($out . '/' . $file, $lines);
};
$writeTable('shop.jsonl', $shops);
$writeTable('notice.jsonl', $notices);
$writeTable('noticeShop.jsonl', $noticeShops);
$write('noticeList.json', $noticeList);
$write('noticeFeed.json', $noticeFeed);
$write('notice.json', $notice);
$write('noticeRef.json', $noticeRef);
$write('shopList.json', $shopList);
$write('shop.json', $shop);
$write('officeNoticeList.json', $officeNoticeList);
$write('officeNotice.json', $officeNotice);

echo 'shops=', count($shops), ' notices=', count($notices), ' noticeShops=', count($noticeShops), "\n";
