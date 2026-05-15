<?php

declare(strict_types=1);

namespace App\Identity\Resource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;

#[ApiResource(
    shortName: 'Registration',
    operations: [
        new Post(
            uriTemplate: '/auth/register',
            status: 201,
            messenger: 'input',
            output: RegistrationOutput::class,
        ),
    ],
)]
final class RegistrationInput
{
    public string $email    = '';
    public string $password = '';
}
