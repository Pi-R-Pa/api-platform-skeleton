<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Domain\Entity;

use App\Identity\Entity\User;
use App\Identity\Event\EmailVerified;
use App\Identity\Event\UserRegistered;
use App\Identity\ValueObject\Email;
use App\Identity\ValueObject\HashedPassword;
use App\Identity\ValueObject\VerificationToken;
use DomainException;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testRegister(): void
    {
        $user = User::register(
            Email::fromString('test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $this->assertSame('test@example.com', $user->getEmail()->toString());
        $this->assertFalse($user->isEmailVerified());
        $this->assertFalse($user->getVerificationToken()->isEmpty());

        $events = $user->pullDomainEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(UserRegistered::class, $events[0]);
    }

    public function testVerifyEmail(): void
    {
        $user = User::register(
            Email::fromString('test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $token = $user->getVerificationToken();
        $user->pullDomainEvents(); // clear registration event

        $user->verifyEmail($token);

        $this->assertTrue($user->isEmailVerified());
        $this->assertTrue($user->getVerificationToken()->isEmpty());

        $events = $user->pullDomainEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(EmailVerified::class, $events[0]);
    }

    public function testVerifyEmailWithWrongTokenThrows(): void
    {
        $user = User::register(
            Email::fromString('test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $wrongToken = VerificationToken::generate();

        $this->expectException(DomainException::class);
        $user->verifyEmail($wrongToken);
    }

    public function testVerifyEmailAlreadyVerifiedThrows(): void
    {
        $user = User::register(
            Email::fromString('test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $token = $user->getVerificationToken();
        $user->verifyEmail($token);

        $this->expectException(DomainException::class);
        $user->verifyEmail($token);
    }

    public function testRegisterViaSso(): void
    {
        $user = User::registerViaSso(
            Email::fromString('sso@google.com'),
            googleId: 'google-123',
        );

        $this->assertTrue($user->isEmailVerified());
        $this->assertSame('google-123', $user->getGoogleId());
        $this->assertTrue($user->getHashedPassword()->isEmpty());
    }

    public function testLinkGoogle(): void
    {
        $user = User::register(
            Email::fromString('test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $user->linkGoogle('google-456');
        $this->assertSame('google-456', $user->getGoogleId());
    }

    public function testLinkMicrosoft(): void
    {
        $user = User::register(
            Email::fromString('test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $user->linkMicrosoft('ms-789');
        $this->assertSame('ms-789', $user->getMicrosoftId());
    }
}
