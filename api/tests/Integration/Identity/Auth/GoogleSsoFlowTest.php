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

final class GoogleSsoFlowTest extends WebTestCase
{
    public function testRejectsMissingCodeOrRedirectUri(): void
    {
        $client = self::createClient();

        $this->postJson($client, '/auth/sso/google', ['code' => 'abc']);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('Missing code or redirectUri', (string) $client->getResponse()->getContent());
    }

    public function testTokenExchangeFailureReturns400(): void
    {
        $client = self::createClient();
        self::mockHttpClient($client, [
            new MockResponse('{"error":"invalid_grant"}', ['http_code' => 400]),
        ]);

        $this->postJson($client, '/auth/sso/google', [
            'code'        => 'bad-code',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('Failed to exchange Google authorization code', (string) $client->getResponse()->getContent());
    }

    public function testMissingIdTokenReturns400(): void
    {
        $client = self::createClient();
        self::mockHttpClient($client, [
            new MockResponse('{"access_token":"x"}', ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']]),
        ]);

        $this->postJson($client, '/auth/sso/google', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('No id_token', (string) $client->getResponse()->getContent());
    }

    public function testMalformedIdTokenReturns400(): void
    {
        $client = self::createClient();
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['id_token' => 'not-a-jwt']),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/google', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('Malformed Google id_token', (string) $client->getResponse()->getContent());
    }

    public function testAudienceMismatchReturns400(): void
    {
        $client  = self::createClient();
        $idToken = self::makeIdToken(['sub' => 'g-1', 'email' => 'a@example.com', 'aud' => 'wrong-audience']);
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['id_token' => $idToken]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/google', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('audience mismatch', (string) $client->getResponse()->getContent());
    }

    public function testNewUserCreatedOnFirstSso(): void
    {
        $client   = self::createClient();
        $email    = self::uniqueEmail('google-new');
        $googleId = 'google-sub-' . bin2hex(random_bytes(6));
        $idToken  = self::makeIdToken(['sub' => $googleId, 'email' => $email, 'aud' => self::googleClientId()]);

        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['id_token' => $idToken]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/google', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(200);
        $body = self::decode($client->getResponse()->getContent());
        self::assertNotEmpty($body['token'] ?? null);
        self::assertSame($email, $body['user']['email'] ?? null);

        self::clearEm();
        $user = self::repo()->findByGoogleId($googleId);
        self::assertInstanceOf(User::class, $user);
        self::assertTrue($user->isEmailVerified());
    }

    public function testExistingUserFoundByGoogleId(): void
    {
        self::bootKernel();
        $email    = self::uniqueEmail('google-existing-gid');
        $googleId = 'google-sub-' . bin2hex(random_bytes(6));
        $user     = User::registerViaSso(Email::fromString($email), googleId: $googleId);
        self::repo()->save($user);
        self::ensureKernelShutdown();

        $client  = self::createClient();
        $idToken = self::makeIdToken(['sub' => $googleId, 'email' => $email, 'aud' => self::googleClientId()]);
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['id_token' => $idToken]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/google', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(200);
    }

    public function testExistingEmailGetsGoogleLinked(): void
    {
        self::bootKernel();
        $email = self::uniqueEmail('google-link');
        $user  = User::register(Email::fromString($email), HashedPassword::fromHash('$2y$04$abcdefghijklmnopqrstuv'));
        self::repo()->save($user);
        self::ensureKernelShutdown();

        $client   = self::createClient();
        $googleId = 'google-sub-' . bin2hex(random_bytes(6));
        $idToken  = self::makeIdToken(['sub' => $googleId, 'email' => $email, 'aud' => self::googleClientId()]);
        self::mockHttpClient($client, [
            new MockResponse(
                (string) json_encode(['id_token' => $idToken]),
                ['http_code' => 200, 'response_headers' => ['content-type' => 'application/json']],
            ),
        ]);

        $this->postJson($client, '/auth/sso/google', [
            'code'        => 'c',
            'redirectUri' => 'https://app.example.com/callback',
        ]);

        self::assertResponseStatusCodeSame(200);

        self::clearEm();
        $linked = self::repo()->findByEmail(Email::fromString($email));
        self::assertSame($googleId, $linked->getGoogleId());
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

    private static function makeIdToken(array $payload): string
    {
        $b64    = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $header = $b64((string) json_encode(['alg' => 'none', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $body   = $b64((string) json_encode($payload, JSON_THROW_ON_ERROR));

        return $header . '.' . $body . '.signature';
    }

    private static function googleClientId(): string
    {
        $id = $_SERVER['GOOGLE_CLIENT_ID'] ?? $_ENV['GOOGLE_CLIENT_ID'] ?? '';

        return is_string($id) ? $id : '';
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
