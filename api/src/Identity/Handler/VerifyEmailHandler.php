<?php

declare(strict_types=1);

namespace App\Identity\Handler;

use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\Resource\VerifyEmailInput;
use App\Identity\Resource\VerifyEmailOutput;
use App\Identity\ValueObject\VerificationToken;
use App\Technical\Security\XssGuard;
use DomainException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'command.bus')]
final class VerifyEmailHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly XssGuard $xssGuard,
    ) {
    }

    public function __invoke(VerifyEmailInput $input): VerifyEmailOutput
    {
        $token = $this->xssGuard->rejectHtml($input->token, 'token');

        $user = $this->userRepository->findByVerificationToken($token);

        if (null === $user) {
            throw new DomainException('Invalid or expired verification token.');
        }

        $user->verifyEmail(VerificationToken::fromString($token));

        $this->userRepository->save($user);

        $output          = new VerifyEmailOutput();
        $output->message = 'Email verified successfully. You can now log in.';

        return $output;
    }
}
