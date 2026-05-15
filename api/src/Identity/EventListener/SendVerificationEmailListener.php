<?php

declare(strict_types=1);

namespace App\Identity\EventListener;

use App\Identity\Event\UserRegistered;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler(bus: 'command.bus')]
final class SendVerificationEmailListener
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $appUrl,
        private readonly string $fromEmail,
    ) {
    }

    public function __invoke(UserRegistered $event): void
    {
        $verificationUrl = sprintf(
            '%s/auth/verify-email?token=%s',
            rtrim($this->appUrl, '/'),
            $event->verificationToken,
        );

        $email = new Email()
            ->from($this->fromEmail)
            ->to($event->email)
            ->subject('Verify your account')
            ->html(sprintf(
                '<h1>Welcome!</h1>
                <p>Please verify your email address by clicking the link below:</p>
                <p><a href="%s">Verify my email</a></p>
                <p>If you did not create an account, you can safely ignore this email.</p>',
                $verificationUrl,
            ));

        $this->mailer->send($email);
    }
}
