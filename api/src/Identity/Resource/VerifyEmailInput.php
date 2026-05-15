<?php

declare(strict_types=1);

namespace App\Identity\Resource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;

#[ApiResource(
    shortName: 'EmailVerification',
    operations: [
        new Post(
            uriTemplate: '/auth/verify-email',
            status: 200,
            messenger: 'input',
            output: VerifyEmailOutput::class,
        ),
    ],
)]
final class VerifyEmailInput
{
    public string $token = '';
}
