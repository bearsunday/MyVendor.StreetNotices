<?php

declare(strict_types=1);

namespace MyVendor\StreetNotices\Factory;

use MyVendor\StreetNotices\Entity\Notice;

use function array_map;
use function str_contains;
use function str_replace;

final readonly class NoticeFactory
{
    public function factory(string $id, string $title, string $body, string $postedAt): Notice
    {
        return new Notice($id, $title, $body, $this->rfc3339($postedAt));
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<Notice>
     */
    public function fromRows(array $rows): array
    {
        return array_map(fn (array $row): Notice => $this->factory(
            (string) $row['id'],
            (string) $row['title'],
            (string) $row['body'],
            (string) $row['posted_at'],
        ), $rows);
    }

    /** A database DATETIME (`2026-12-14 00:00:00`, stored in UTC) as RFC 3339. */
    private function rfc3339(string $dateTime): string
    {
        if (str_contains($dateTime, 'T')) {
            return $dateTime;
        }

        return str_replace(' ', 'T', $dateTime) . 'Z';
    }
}
