<?php

declare(strict_types=1);

namespace App\Identity\ValueObject;

use InvalidArgumentException;

final readonly class HashedPassword
{
    private function __construct(private string $hash)
    {
    }

    public static function fromHash(string $hash): self
    {
        if (empty($hash)) {
            throw new InvalidArgumentException('Password hash cannot be empty.');
        }

        return new self($hash);
    }

    /**
     * Null hash for SSO users who don't have a password.
     */
    public static function none(): self
    {
        return new self('');
    }

    public function toString(): string
    {
        return $this->hash;
    }

    public function isEmpty(): bool
    {
        return '' === $this->hash;
    }

    public function __toString(): string
    {
        return $this->hash;
    }
}
