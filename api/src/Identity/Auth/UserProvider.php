<?php

declare(strict_types=1);

namespace App\Identity\Auth;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\ValueObject\Email;
use App\Identity\ValueObject\UserId;
use InvalidArgumentException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<User>
 */
final class UserProvider implements UserProviderInterface
{
    public function __construct(private readonly UserRepositoryInterface $userRepository)
    {
    }

    /**
     * Loads a user by UUID (JWT refresh) or by email (json_login).
     */
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $user = $this->loadByUuidOrEmail($identifier);

        if (null === $user) {
            $exception = new UserNotFoundException(sprintf('User "%s" not found.', $identifier));
            $exception->setUserIdentifier($identifier);
            throw $exception;
        }

        return $user;
    }

    private function loadByUuidOrEmail(string $identifier): ?User
    {
        try {
            return $this->userRepository->findByUuid(UserId::fromString($identifier));
        } catch (InvalidArgumentException) {
            // Not a valid UUID — fall through to email lookup
        }

        try {
            return $this->userRepository->findByEmail(Email::fromString($identifier));
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class;
    }
}
