<?php

declare(strict_types=1);

namespace App\Identity\Resource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\Identity\Provider\MeProvider;

#[ApiResource(
    shortName: 'Me',
    operations: [
        new Get(
            uriTemplate: '/auth/me',
            provider: MeProvider::class,
            security: "is_granted('ROLE_USER')",
        ),
    ],
)]
final class MeOutput
{
    public string $uuid             = '';
    public string $email            = '';
    public bool $emailVerified      = false;
    public ?string $googleLinked    = null;
    public ?string $microsoftLinked = null;
}
