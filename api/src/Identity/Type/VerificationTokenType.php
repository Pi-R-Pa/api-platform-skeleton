<?php

declare(strict_types=1);

namespace App\Identity\Type;

use App\Identity\ValueObject\VerificationToken;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class VerificationTokenType extends Type
{
    public const string NAME = 'verification_token';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'VARCHAR(64)';
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?VerificationToken
    {
        if (null === $value) {
            return null;
        }

        $str = (string) $value;
        if ('' === $str) {
            return VerificationToken::none();
        }

        return VerificationToken::fromString($str);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        if ($value instanceof VerificationToken) {
            return $value->toString();
        }

        return (string) $value;
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
