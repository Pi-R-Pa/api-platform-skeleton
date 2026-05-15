<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Technical\Security;

use App\Technical\Security\EventListener\CsrfRequestListener;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\BrowserKit\Cookie;

final class CsrfProtectionEndpointsTest extends WebTestCase
{
    private const PROTECTED_ROUTE = '/_test/csrf-probe';

    private static function createCsrfClient(): \Symfony\Bundle\FrameworkBundle\KernelBrowser
    {
        return self::createClient(['environment' => 'csrf_test']);
    }

    public function testResponseSetsCsrfCookieOnMainRequest(): void
    {
        $client = self::createCsrfClient();

        $client->request('GET', '/csrf-cookie-probe');

        $responseCookies = $client->getResponse()->headers->getCookies();
        $csrfCookie      = null;

        foreach ($responseCookies as $cookie) {
            if (CsrfRequestListener::CSRF_COOKIE === $cookie->getName()) {
                $csrfCookie = $cookie;
                break;
            }
        }

        self::assertNotNull($csrfCookie);
        self::assertSame('strict', $csrfCookie->getSameSite());
        self::assertTrue($csrfCookie->isSecure());
        self::assertFalse($csrfCookie->isHttpOnly());
    }

    public function testPostWithoutCsrfCookieIsRejected(): void
    {
        $client = self::createCsrfClient();

        $client->request('POST', self::PROTECTED_ROUTE, server: [
            'CONTENT_TYPE'      => 'application/json',
            'HTTP_ACCEPT'       => 'application/json',
            'HTTP_X_CSRF_TOKEN' => 'known-token',
        ], content: json_encode(['probe' => true], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('Missing CSRF token.', (string) $client->getResponse()->getContent());
    }

    public function testPostWithoutCsrfHeaderIsRejected(): void
    {
        $client = self::createCsrfClient();
        $client->getCookieJar()->set(new Cookie(CsrfRequestListener::CSRF_COOKIE, 'known-token'));

        $client->request('POST', self::PROTECTED_ROUTE, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT'  => 'application/json',
        ], content: json_encode(['probe' => true], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('Missing CSRF token header.', (string) $client->getResponse()->getContent());
    }

    public function testPostWithMismatchedCsrfTokensIsRejected(): void
    {
        $client = self::createCsrfClient();
        $client->getCookieJar()->set(new Cookie(CsrfRequestListener::CSRF_COOKIE, 'cookie-token'));

        $client->request('POST', self::PROTECTED_ROUTE, server: [
            'CONTENT_TYPE'      => 'application/json',
            'HTTP_ACCEPT'       => 'application/json',
            'HTTP_X_CSRF_TOKEN' => 'header-token',
        ], content: json_encode(['probe' => true], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('Invalid CSRF token.', (string) $client->getResponse()->getContent());
    }

    public function testPostWithMatchingCsrfTokensPassesCsrfCheck(): void
    {
        $client = self::createCsrfClient();

        $token = 'matching-token';
        $client->getCookieJar()->set(new Cookie(CsrfRequestListener::CSRF_COOKIE, $token));

        $client->request('POST', self::PROTECTED_ROUTE, server: [
            'CONTENT_TYPE'      => 'application/json',
            'HTTP_ACCEPT'       => 'application/json',
            'HTTP_X_CSRF_TOKEN' => $token,
        ], content: json_encode(['probe' => true], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(401);
        self::assertStringContainsString('JWT Token not found', (string) $client->getResponse()->getContent());
    }
}
