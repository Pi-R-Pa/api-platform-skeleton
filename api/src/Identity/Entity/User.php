<?php

declare(strict_types=1);

namespace App\Identity\Entity;

use App\Identity\Event\EmailVerified;
use App\Identity\Event\UserRegistered;
use App\Identity\ValueObject\Email;
use App\Identity\ValueObject\HashedPassword;
use App\Identity\ValueObject\UserId;
use App\Identity\ValueObject\VerificationToken;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use DomainException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_users_email', columns: ['email'])]
#[ORM\Index(name: 'idx_users_google_id', columns: ['google_id'])]
#[ORM\Index(name: 'idx_users_microsoft_id', columns: ['microsoft_id'])]
#[ORM\Index(name: 'idx_users_verification_token', columns: ['verification_token'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: 'user_id', name: 'uuid')]
    private UserId $uuid;

    #[ORM\Column(type: 'email_vo', name: 'email')]
    private Email $email;

    #[ORM\Column(type: 'hashed_password', name: 'password')]
    private HashedPassword $password;

    #[ORM\Column(type: 'boolean', name: 'email_verified')]
    private bool $emailVerified;

    #[ORM\Column(type: 'verification_token', name: 'verification_token')]
    private VerificationToken $verificationToken;

    #[ORM\Column(type: 'string', name: 'google_id', nullable: true)]
    private ?string $googleId;

    #[ORM\Column(type: 'string', name: 'microsoft_id', nullable: true)]
    private ?string $microsoftId;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'updated_at')]
    private DateTimeImmutable $updatedAt;

    /** @var object[] */
    private array $domainEvents = [];

    private function __construct(
        UserId $uuid,
        Email $email,
        HashedPassword $password,
        VerificationToken $verificationToken,
        ?string $googleId = null,
        ?string $microsoftId = null,
    ) {
        $this->uuid              = $uuid;
        $this->email             = $email;
        $this->password          = $password;
        $this->emailVerified     = false;
        $this->verificationToken = $verificationToken;
        $this->googleId          = $googleId;
        $this->microsoftId       = $microsoftId;
        $this->createdAt         = new DateTimeImmutable();
        $this->updatedAt         = new DateTimeImmutable();
    }

    public static function register(Email $email, HashedPassword $password): self
    {
        $uuid  = UserId::generate();
        $token = VerificationToken::generate();

        $user = new self($uuid, $email, $password, $token);
        $user->recordEvent(new UserRegistered(
            $uuid->toString(),
            $email->toString(),
            $token->toString(),
            new DateTimeImmutable(),
        ));

        return $user;
    }

    public static function registerViaSso(Email $email, ?string $googleId = null, ?string $microsoftId = null): self
    {
        $uuid = UserId::generate();

        $user                = new self($uuid, $email, HashedPassword::none(), VerificationToken::none(), $googleId, $microsoftId);
        $user->emailVerified = true;

        return $user;
    }

    public function verifyEmail(VerificationToken $token): void
    {
        if ($this->emailVerified) {
            throw new DomainException('Email is already verified.');
        }

        if ($this->verificationToken->isEmpty()) {
            throw new DomainException('No verification token set.');
        }

        if (!$this->verificationToken->equals($token)) {
            throw new DomainException('Invalid verification token.');
        }

        $this->emailVerified     = true;
        $this->verificationToken = VerificationToken::none();
        $this->updatedAt         = new DateTimeImmutable();

        $this->recordEvent(new EmailVerified(
            $this->uuid->toString(),
            $this->email->toString(),
            new DateTimeImmutable(),
        ));
    }

    public function linkGoogle(string $googleId): void
    {
        $this->googleId  = $googleId;
        $this->updatedAt = new DateTimeImmutable();
    }

    public function linkMicrosoft(string $microsoftId): void
    {
        $this->microsoftId = $microsoftId;
        $this->updatedAt   = new DateTimeImmutable();
    }

    public function getUuid(): UserId
    {
        return $this->uuid;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function getHashedPassword(): HashedPassword
    {
        return $this->password;
    }

    /** @return non-empty-string */
    public function getUserIdentifier(): string
    {
        return $this->uuid->toString();
    }

    public function getPassword(): ?string
    {
        $password = $this->password->toString();

        return '' === $password ? null : $password;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerified;
    }

    /** @return string[] */
    public function getRoles(): array
    {
        if (!$this->emailVerified) {
            return ['ROLE_UNVERIFIED'];
        }

        return ['ROLE_USER'];
    }

    public function eraseCredentials(): void
    {
    }

    public function getVerificationToken(): VerificationToken
    {
        return $this->verificationToken;
    }

    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }

    public function getMicrosoftId(): ?string
    {
        return $this->microsoftId;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return object[] */
    public function pullDomainEvents(): array
    {
        $events             = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }

    private function recordEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }
}
