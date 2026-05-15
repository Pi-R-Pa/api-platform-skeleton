<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain\ValueObject;

use App\Identity\ValueObject\UserId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UserIdTest extends TestCase
{
    public function testGenerate(): void
    {
        $uuid = UserId::generate();
        $this->assertNotEmpty($uuid->toString());
    }

    public function testFromString(): void
    {
        $uuid       = '0193a5b0-7e8c-7000-8000-000000000001';
        $parsedUuid = UserId::fromString($uuid);
        $this->assertSame($uuid, $parsedUuid->toString());
    }

    public function testInvalidUuidThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserId::fromString('not-a-uuid');
    }

    public function testEquality(): void
    {
        $uuid = '0193a5b0-7e8c-7000-8000-000000000001';
        $a    = UserId::fromString($uuid);
        $b    = UserId::fromString($uuid);
        $this->assertTrue($a->equals($b));
    }

    public function testUniqueness(): void
    {
        $a = UserId::generate();
        $b = UserId::generate();
        $this->assertFalse($a->equals($b));
    }
}
