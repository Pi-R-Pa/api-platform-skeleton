<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Auth;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\ValueObject\Email;
use App\Identity\ValueObject\HashedPassword;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class MicrosoftSsoFlowTest extends WebTestCase
{
    public function testRejectsMissingCodeOrRedirectUri(): void
    {
        $client = self::createClient();

        $this->postJson($client, '/auth/sso/microsoft', ['redirectUri' => 'https://app.example.com/callback']);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('Missing code or redirectUri', (string) $client->getResponse()->getContent());
    }

    public function testTokenExchangeFailureReturns400(): void
    {
        $client = self::createClient();
        self::mockHttpClient($client, [
            new MockResponse('{"error":"invalid_grant"}', ['http_code' => 400]),
        ]);

        $this->postJson($client, '/auth/sso/microsoft', [
            'code'        => 'bad',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('Failed to exchange Microsoft authorization code', (string) $client->getResponse()->getContent());
    }

    public function testGraphCallFailureReturns400(): void
    {
        $client = self::createClient();
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['access_token' => 'tok-1']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
            new MockResponse('{}', ['http_code' => 500]),
        ]);

        $this->postJson($client, '/auth/sso/microsoft', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('Failed to get Microsoft user info', (string) $client->getResponse()->getContent());
    }

    public function testMissingEmailInUserInfoReturns400(): void
    {
        $client = self::createClient();
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['access_token' => 'tok-2']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
            new MockResponse(
                (string) json_encode(['id' => 'ms-id-no-email']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/microsoft', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('No email found', (string) $client->getResponse()->getContent());
    }

    public function testNewUserCreatedOnFirstSso(): void
    {
        $client      = self::createClient();
        $email       = self::uniqueEmail('ms-new');
        $microsoftId = 'ms-' . bin2hex(random_bytes(6));

        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['access_token' => 'tok-3']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
            new MockResponse(
                (string) json_encode(['id' => $microsoftId, 'mail' => $email]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/microsoft', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(200);
        $body = self::decode($client->getResponse()->getContent());
        self::assertNotEmpty($body['token'] ?? null);
        self::assertSame($email, $body['user']['email'] ?? null);

        self::clearEm();
        $user = self::repo()->findByMicrosoftId($microsoftId);
        self::assertInstanceOf(User::class, $user);
        self::assertTrue($user->isEmailVerified());
    }

    public function testFallsBackToUserPrincipalNameWhenMailMissing(): void
    {
        $client      = self::createClient();
        $email       = self::uniqueEmail('ms-upn');
        $microsoftId = 'ms-' . bin2hex(random_bytes(6));

        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['access_token' => 'tok-4']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
            new MockResponse(
                (string) json_encode(['id' => $microsoftId, 'userPrincipalName' => $email]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/microsoft', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(200);
    }

    public function testExistingUserFoundByMicrosoftId(): void
    {
        self::bootKernel();
        $email       = self::uniqueEmail('ms-existing-mid');
        $microsoftId = 'ms-' . bin2hex(random_bytes(6));
        $user        = User::registerViaSso(Email::fromString($email), microsoftId: $microsoftId);
        self::repo()->save($user);
        self::ensureKernelShutdown();

        $client = self::createClient();
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['access_token' => 'tok-5']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
            new MockResponse(
                (string) json_encode(['id' => $microsoftId, 'mail' => $email]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/microsoft', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(200);
    }

    public function testExistingEmailGetsMicrosoftLinked(): void
    {
        self::bootKernel();
        $email = self::uniqueEmail('ms-link');
        $user  = User::register(Email::fromString($email), HashedPassword::fromHash('$2y$04$abcdefghijklmnopqrstuv'));
        self::repo()->save($user);
        self::ensureKernelShutdown();

        $client      = self::createClient();
        $microsoftId = 'ms-' . bin2hex(random_bytes(6));
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['access_token' => 'tok-6']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
            new MockResponse(
                (string) json_encode(['id' => $microsoftId, 'mail' => $email]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/microsoft', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(200);

        self::clearEm();
        $linked = self::repo()->findByEmail(Email::fromString($email));
        self::assertSame($microsoftId, $linked->getMicrosoftId());
    }

    /** Helpers */

    private function postJson(KernelBrowser $client, string $uri, array $payload): void
    {
        $client->request('POST', $uri, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT'  => 'application/json',
        ], content: (string) json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private static function mockHttpClient(KernelBrowser $client, array $responses): void
    {
        $client->disableReboot();
        self::getContainer()->set('http_client', new MockHttpClient($responses));
    }

    private static function uniqueEmail(string $tag): string
    {
        return sprintf('%s_%s@example.com', $tag, bin2hex(random_bytes(6)));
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
