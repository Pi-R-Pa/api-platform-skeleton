<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Auth;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\ValueObject\Email;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AuthenticationFlowTest extends WebTestCase
{
    private const string PASSWORD = 'StrongPassword123!';

    public function testRegisterReturnsCreatedAndPersistsUser(): void
    {
        $client = self::createClient();
        $email  = self::uniqueEmail('register-ok');

        $this->postJsonLd($client, '/auth/register', [
            'email'    => $email,
            'password' => self::PASSWORD,
        ], remoteAddr: self::uniqueIp());

        self::assertResponseStatusCodeSame(201);

        $body = self::decode($client->getResponse()->getContent());
        self::assertSame($email, $body['email'] ?? null);
        self::assertNotEmpty($body['uuid'] ?? null);
        self::assertStringContainsString('Registration successful', $body['message'] ?? '');

        $persisted = self::repo()->findByEmail(Email::fromString($email));
        self::assertInstanceOf(User::class, $persisted);
        self::assertFalse($persisted->isEmailVerified());
        self::assertFalse($persisted->getVerificationToken()->isEmpty());
    }

    public function testRegisterRejectsDuplicateEmail(): void
    {
        $client = self::createClient();
        $email  = self::uniqueEmail('register-dup');
        $ip     = self::uniqueIp();

        $this->postJsonLd($client, '/auth/register', [
            'email'    => $email,
            'password' => self::PASSWORD,
        ], remoteAddr: $ip);
        self::assertResponseStatusCodeSame(201);

        $this->postJsonLd($client, '/auth/register', [
            'email'    => $email,
            'password' => self::PASSWORD,
        ], remoteAddr: $ip);

        self::assertResponseStatusCodeSame(500);
        self::assertStringContainsString('already exists', (string) $client->getResponse()->getContent());
    }

    public function testVerifyEmailWithValidTokenSucceeds(): void
    {
        $client = self::createClient();
        $email  = self::uniqueEmail('verify-ok');

        $this->postJsonLd($client, '/auth/register', [
            'email'    => $email,
            'password' => self::PASSWORD,
        ], remoteAddr: self::uniqueIp());
        self::assertResponseStatusCodeSame(201);

        $user  = self::repo()->findByEmail(Email::fromString($email));
        $token = $user->getVerificationToken()->toString();

        $this->postJsonLd($client, '/auth/verify-email', ['token' => $token]);

        self::assertResponseStatusCodeSame(200);
        self::assertStringContainsString('verified successfully', (string) $client->getResponse()->getContent());

        self::clearEm();
        $verified = self::repo()->findByEmail(Email::fromString($email));
        self::assertTrue($verified->isEmailVerified());
        self::assertTrue($verified->getVerificationToken()->isEmpty());
    }

    public function testVerifyEmailWithInvalidTokenFails(): void
    {
        $client = self::createClient();

        $this->postJsonLd($client, '/auth/verify-email', [
            'token' => str_repeat('a', 64),
        ]);

        self::assertResponseStatusCodeSame(500);
        self::assertStringContainsString('Invalid or expired verification token', (string) $client->getResponse()->getContent());
    }

    public function testLoginIssuesJwtForVerifiedUser(): void
    {
        $client = self::createClient();
        $email  = self::uniqueEmail('login-ok');
        $ip     = self::uniqueIp();

        $this->registerAndVerify($client, $email, $ip);

        $client->request('POST', '/auth/token', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT'  => 'application/json',
            'REMOTE_ADDR'  => $ip,
        ], content: (string) json_encode([
            'email'    => $email,
            'password' => self::PASSWORD,
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(200);

        $body = self::decode($client->getResponse()->getContent());
        self::assertNotEmpty($body['token'] ?? null);
    }

    public function testMeReturnsAuthenticatedUserPayload(): void
    {
        $client = self::createClient();
        $email  = self::uniqueEmail('me-ok');
        $ip     = self::uniqueIp();

        $token = $this->registerVerifyAndLogin($client, $email, $ip);

        $client->request('GET', '/auth/me', server: [
            'HTTP_ACCEPT'        => 'application/ld+json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        self::assertResponseStatusCodeSame(200);
        $body = self::decode($client->getResponse()->getContent());
        self::assertSame($email, $body['email'] ?? null);
        self::assertTrue($body['emailVerified'] ?? false);
        self::assertNotEmpty($body['uuid'] ?? null);
        self::assertNull($body['googleLinked'] ?? null);
        self::assertNull($body['microsoftLinked'] ?? null);
    }

    public function testMeRequiresAuthentication(): void
    {
        $client = self::createClient();

        $client->request('GET', '/auth/me', server: [
            'HTTP_ACCEPT' => 'application/ld+json',
        ]);

        self::assertResponseStatusCodeSame(401);
    }

    public function testLoginRejectsBadCredentials(): void
    {
        $client = self::createClient();
        $email  = self::uniqueEmail('login-bad');
        $ip     = self::uniqueIp();

        $this->registerAndVerify($client, $email, $ip);

        $client->request('POST', '/auth/token', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT'  => 'application/json',
            'REMOTE_ADDR'  => $ip,
        ], content: (string) json_encode([
            'email'    => $email,
            'password' => 'WrongPassword!!!',
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(401);
    }

    /** Helpers */

    private function registerVerifyAndLogin(KernelBrowser $client, string $email, string $ip): string
    {
        $this->registerAndVerify($client, $email, $ip);

        $client->request('POST', '/auth/token', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT'  => 'application/json',
            'REMOTE_ADDR'  => $ip,
        ], content: (string) json_encode([
            'email'    => $email,
            'password' => self::PASSWORD,
        ], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(200);

        $body = self::decode($client->getResponse()->getContent());

        return (string) ($body['token'] ?? '');
    }

    private function registerAndVerify(KernelBrowser $client, string $email, string $ip): void
    {
        $this->postJsonLd($client, '/auth/register', [
            'email'    => $email,
            'password' => self::PASSWORD,
        ], remoteAddr: $ip);
        self::assertResponseStatusCodeSame(201);

        $token = self::repo()
            ->findByEmail(Email::fromString($email))
            ->getVerificationToken()
            ->toString();

        $this->postJsonLd($client, '/auth/verify-email', ['token' => $token]);
        self::assertResponseStatusCodeSame(200);
        self::clearEm();
    }

    private function postJsonLd(KernelBrowser $client, string $uri, array $payload, string $remoteAddr = '10.20.0.99'): void
    {
        $client->request('POST', $uri, server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT'  => 'application/ld+json',
            'REMOTE_ADDR'  => $remoteAddr,
        ], content: (string) json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private static function uniqueEmail(string $tag): string
    {
        return sprintf('%s_%s@example.com', $tag, bin2hex(random_bytes(6)));
    }

    /**
     * Pseudo-random unicast IP from the 10.0.0.0/8 block to dodge the Redis-backed
     * rate limiter accumulating quota across local test runs.
     */
    private static function uniqueIp(): string
    {
        return sprintf('10.%d.%d.%d', random_int(1, 254), random_int(1, 254), random_int(1, 254));
    }

    private static function repo(): UserRepositoryInterface
    {
        return self::getContainer()->get(UserRepositoryInterface::class);
    }

    private static function clearEm(): void
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();
    }

    private static function decode(string|false $content): array
    {
        if (false === $content || '' === $content) {
            return [];
        }
        $data = json_decode($content, true);

        return is_array($data) ? $data : [];
    }
}
