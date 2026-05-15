<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain\ValueObject;

use App\Identity\ValueObject\Email;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testValidEmail(): void
    {
        $email = Email::fromString('user@example.com');
        $this->assertSame('user@example.com', $email->toString());
    }

    public function testEmailIsNormalized(): void
    {
        $email = Email::fromString('  USER@EXAMPLE.COM  ');
        $this->assertSame('user@example.com', $email->toString());
    }

    public function testInvalidEmailThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Email::fromString('not-an-email');
    }

    public function testDisposableEmailThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Disposable email addresses are not allowed.');
        Email::fromString('test@yopmail.com');
    }

    public function testOtherDisposableDomainsAreBlocked(): void
    {
        $blocked = [
            'user@mailinator.com',
            'user@guerrillamail.com',
            'user@trashmail.com',
            'user@10minutemail.com',
            'user@temp-mail.org',
            'user@maildrop.cc',
        ];

        foreach ($blocked as $address) {
            try {
                Email::fromString($address);
                $this->fail(sprintf('Expected exception for blocked domain: %s', $address));
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Disposable email addresses are not allowed.', $e->getMessage());
            }
        }
    }

    public function testEquality(): void
    {
        $a = Email::fromString('test@example.com');
        $b = Email::fromString('TEST@example.com');
        $this->assertTrue($a->equals($b));
    }
}
