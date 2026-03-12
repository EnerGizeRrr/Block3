<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use DateTimeZone;
use JsonSerializable;


class Task implements JsonSerializable
{

    public const STATUS_NEW = 'new';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_DONE = 'done';

    public const ALLOWED_STATUSES = [
        self::STATUS_NEW,
        self::STATUS_IN_PROGRESS,
        self::STATUS_DONE,
    ];

    public readonly int $id;
    public readonly string $createdAt;

    public function __construct(
        public string $title,
        public ?string $description = null,
        public string $status = self::STATUS_NEW,
        ?int $id = null,
        ?string $createdAt = null
    ) {
        $this->id = $id ?? (hrtime(true) * 1000 + random_int(10, 100));
        $this->createdAt = $createdAt ?? (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ISO8601);
    }

    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }
}