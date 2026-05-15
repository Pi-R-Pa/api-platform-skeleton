<?php

declare(strict_types=1);

namespace App\Identity\ValueObject;

use InvalidArgumentException;

final readonly class VerificationToken
{
    private function __construct(private string $value)
    {
    }

    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(32)));
    }

    public static function fromString(string $value): self
    {
        if (64 !== strlen($value)) {
            throw new InvalidArgumentException('Invalid verification token format.');
        }

        return new self($value);
    }

    public static function none(): self
    {
        return new self('');
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function isEmpty(): bool
    {
        return '' === $this->value;
    }

    public function equals(self $other): bool
    {
        return hash_equals($this->value, $other->value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
