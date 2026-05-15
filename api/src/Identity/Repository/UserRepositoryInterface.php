<?php

declare(strict_types=1);

namespace App\Identity\Repository;

use App\Identity\Entity\User;
use App\Identity\ValueObject\Email;
use App\Identity\ValueObject\UserId;

interface UserRepositoryInterface
{
    public function save(User $user): void;

    public function findByUuid(UserId $uuid): ?User;

    public function findByEmail(Email $email): ?User;

    public function findByGoogleId(string $googleId): ?User;

    public function findByMicrosoftId(string $microsoftId): ?User;

    public function findByVerificationToken(string $token): ?User;
}
