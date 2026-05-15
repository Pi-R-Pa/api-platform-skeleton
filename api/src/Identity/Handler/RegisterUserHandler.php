<?php

declare(strict_types=1);

namespace App\Identity\Handler;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\Resource\RegistrationInput;
use App\Identity\Resource\RegistrationOutput;
use App\Identity\ValueObject\Email;
use App\Identity\ValueObject\HashedPassword;
use App\Technical\Security\XssGuard;
use DomainException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsMessageHandler(bus: 'command.bus')]
final class RegisterUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly MessageBusInterface $commandBus,
        private readonly XssGuard $xssGuard,
    ) {
    }

    public function __invoke(RegistrationInput $input): RegistrationOutput
    {
        $emailStr = $this->xssGuard->rejectHtml($input->email, 'email');
        $email    = Email::fromString($emailStr);

        $existing = $this->userRepository->findByEmail($email);
        if (null !== $existing) {
            throw new DomainException('A user with this email already exists.');
        }

        $tempUser = User::register($email, HashedPassword::none());
        $hash     = $this->passwordHasher->hashPassword($tempUser, $input->password);

        $user = User::register($email, HashedPassword::fromHash($hash));

        $this->userRepository->save($user);

        foreach ($user->pullDomainEvents() as $event) {
            $this->commandBus->dispatch($event);
        }

        $output          = new RegistrationOutput();
        $output->uuid    = $user->getUuid()->toString();
        $output->email   = $user->getEmail()->toString();
        $output->message = 'Registration successful. Please check your email to verify your account.';

        return $output;
    }
}
