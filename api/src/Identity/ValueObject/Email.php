<?php

declare(strict_types=1);

namespace App\Identity\ValueObject;

use InvalidArgumentException;

final readonly class Email
{
    /** @var array<string> */
    private const array BLOCKED_DOMAINS = [
        // yopmail family
        'yopmail.com', 'yopmail.fr', 'cool.fr.nf', 'jetable.fr.nf', 'courriel.fr.nf',
        'nospam.ze.tc', 'nomail.xl.cx', 'mega.zik.dj', 'speed.1s.fr',
        // mailinator family
        'mailinator.com', 'mailinator.net', 'mailinator.org', 'mailinator2.com',
        // guerrillamail family
        'guerrillamail.com', 'guerrillamail.net', 'guerrillamail.org', 'guerrillamail.de',
        'guerrillamail.biz', 'guerrillamail.info', 'guerrillamailblock.com',
        'sharklasers.com', 'grr.la', 'spam4.me',
        // trashmail family
        'trashmail.com', 'trashmail.at', 'trashmail.io', 'trashmail.me', 'trashmail.net',
        'trashmail.org', 'trashmail.fr', 'trashmail.es', 'trashmail.eu', 'trashmail.xyz',
        'trashemail.de', 'trashmailer.com', 'trashmails.com',
        'trash-mail.at', 'trash-mail.io',
        // 10minutemail family
        '10minutemail.com', '10minutemail.net', '10minutemail.org',
        // tempmail family
        'tempmail.com', 'temp-mail.org', 'tempmail.net', 'tempmail.ninja', 'tempmail2.com',
        'tempemail.com', 'tempemail.net', 'tempinbox.com', 'tempinbox.co.uk',
        'tempr.email', 'tempalias.com',
        // throwaway
        'throwam.com', 'throwaway.email',
        // other well-known providers
        'fakeinbox.com', 'mailnull.com', 'maildrop.cc', 'dispostable.com',
        'mintemail.com', 'discard.email',
        'spamgourmet.com', 'spamgourmet.net', 'spamgourmet.org',
        'mailnesia.com', 'mailsac.com', 'dodgit.com',
        'spamfree24.org', 'spamcorpse.com', 'mohmal.com',
        'getnada.com', 'nada.ltd', 'mailtemp.info',
        'getairmail.com', 'incognitomail.com',
        'wegwerfmail.de', 'wegwerfmail.net', 'wegwerfmail.org',
        'zehnminutenmail.de', 'sofort-mail.de',
        'spambox.us', 'spamcannon.com', 'spamtrap.ro',
        'spam.la', 'spam.su', 'spaml.com', 'spaml.de',
        'filzmail.com', 'klzlk.com', 'trbvm.com',
    ];

    /** @param non-empty-string $value */
    private function __construct(private string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalized = mb_strtolower(trim($value));

        if (!filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(sprintf('Invalid email address: "%s"', $value));
        }

        $domain = substr($normalized, strrpos($normalized, '@') + 1);
        if (in_array($domain, self::BLOCKED_DOMAINS, true)) {
            throw new InvalidArgumentException('Disposable email addresses are not allowed.');
        }

        \assert('' !== $normalized);

        return new self($normalized);
    }

    /** @return non-empty-string */
    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
