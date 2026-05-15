<?php

declare(strict_types=1);

namespace App\Identity\Event;

use DateTimeImmutable;

final readonly class EmailVerified
{
    public function __construct(
        public string $userId,
        public string $email,
        public DateTimeImmutable $occurredAt,
    ) {
    }
}
