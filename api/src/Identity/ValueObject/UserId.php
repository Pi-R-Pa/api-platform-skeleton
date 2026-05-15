<?php

declare(strict_types=1);

namespace App\Identity\ValueObject;

use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

final readonly class UserId
{
    /** @param non-empty-string $value */
    private function __construct(private string $value)
    {
    }

    public static function generate(): self
    {
        /** @var non-empty-string $uuid */
        $uuid = Uuid::v7()->toRfc4122();

        return new self($uuid);
    }

    public static function fromString(string $value): self
    {
        if ('' === $value || !Uuid::isValid($value)) {
            throw new InvalidArgumentException(sprintf('Invalid UserId: "%s"', $value));
        }

        return new self($value);
    }

    /** @return non-empty-string */
    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    /** @return non-empty-string */
    public function __toString(): string
    {
        return $this->value;
    }
}
