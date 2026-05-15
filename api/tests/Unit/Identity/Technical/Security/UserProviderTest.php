<?php

declare(strict_types=1);

namespace App\Tests\Unit\Identity\Technical\Security;

use App\Identity\Auth\UserProvider;
use App\Identity\Entity\User;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\ValueObject\Email;
use App\Identity\ValueObject\HashedPassword;
use App\Identity\ValueObject\UserId;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

final class UserProviderTest extends TestCase
{
    /** @var UserRepositoryInterface&MockObject */
    private UserRepositoryInterface $userRepository;

    private UserProvider $userProvider;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepositoryInterface::class);
        $this->userProvider   = new UserProvider($this->userRepository);
    }

    public function testLoadUserByIdentifierLoadsByUuid(): void
    {
        $user = User::register(
            Email::fromString('uuid-test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $uuid = $user->getUuid()->toString();

        $this->userRepository
            ->expects($this->once())
            ->method('findByUuid')
            ->with($this->callback(static fn (UserId $userId): bool => $userId->toString() === $uuid))
            ->willReturn($user);

        $this->userRepository
            ->expects($this->never())
            ->method('findByEmail');

        $loadedUser = $this->userProvider->loadUserByIdentifier($uuid);

        $this->assertSame($user, $loadedUser);
    }

    public function testLoadUserByIdentifierLoadsByEmail(): void
    {
        $user = User::register(
            Email::fromString('email-test@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $email = 'email-test@example.com';

        $this->userRepository
            ->expects($this->never())
            ->method('findByUuid');

        $this->userRepository
            ->expects($this->once())
            ->method('findByEmail')
            ->with($this->callback(static fn (Email $value): bool => $value->toString() === $email))
            ->willReturn($user);

        $loadedUser = $this->userProvider->loadUserByIdentifier($email);

        $this->assertSame($user, $loadedUser);
    }

    public function testLoadUserByIdentifierThrowsWhenIdentifierIsInvalid(): void
    {
        $identifier = 'not-a-uuid-and-not-an-email';

        $this->userRepository
            ->expects($this->never())
            ->method('findByUuid');

        $this->userRepository
            ->expects($this->never())
            ->method('findByEmail');

        try {
            $this->userProvider->loadUserByIdentifier($identifier);
            self::fail('Expected UserNotFoundException to be thrown.');
        } catch (UserNotFoundException $exception) {
            $this->assertSame($identifier, $exception->getUserIdentifier());
            $this->assertStringContainsString('not found', $exception->getMessage());
        }
    }

    public function testRefreshUserReloadsByUuidIdentifier(): void
    {
        $authenticatedUser = User::register(
            Email::fromString('refresh-auth@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $reloadedUser = User::register(
            Email::fromString('refresh-reloaded@example.com'),
            HashedPassword::fromHash('$2y$hashed'),
        );

        $identifier = $authenticatedUser->getUserIdentifier();

        $this->userRepository
            ->expects($this->once())
            ->method('findByUuid')
            ->with($this->callback(static fn (UserId $userId): bool => $userId->toString() === $identifier))
            ->willReturn($reloadedUser);

        $this->userRepository
            ->expects($this->never())
            ->method('findByEmail');

        $refreshedUser = $this->userProvider->refreshUser($authenticatedUser);

        $this->assertSame($reloadedUser, $refreshedUser);
    }
}
