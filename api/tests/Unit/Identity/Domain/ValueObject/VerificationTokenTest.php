<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain\ValueObject;

use App\Identity\ValueObject\VerificationToken;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class VerificationTokenTest extends TestCase
{
    public function testGenerate(): void
    {
        $token = VerificationToken::generate();
        $this->assertSame(64, strlen($token->toString()));
    }

    public function testFromString(): void
    {
        $hex   = bin2hex(random_bytes(32));
        $token = VerificationToken::fromString($hex);
        $this->assertSame($hex, $token->toString());
    }

    public function testInvalidLengthThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        VerificationToken::fromString('tooshort');
    }

    public function testNone(): void
    {
        $token = VerificationToken::none();
        $this->assertTrue($token->isEmpty());
    }

    public function testEquality(): void
    {
        $hex = bin2hex(random_bytes(32));
        $a   = VerificationToken::fromString($hex);
        $b   = VerificationToken::fromString($hex);
        $this->assertTrue($a->equals($b));
    }
}
