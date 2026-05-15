<?php

declare(strict_types=1);

namespace App\Tests\Integration\Identity\Technical\Security;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class XssProtectionEndpointsTest extends WebTestCase
{
    public function testRegisterEndpointRejectsHtmlPayload(): void
    {
        $client = self::createClient();

        $client->request('POST', '/auth/register', server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT'  => 'application/ld+json',
            'REMOTE_ADDR'  => '10.42.42.42',
        ], content: json_encode([
            'email'    => '<script>alert(1)</script>',
            'password' => 'StrongPassword123!',
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('HTML content is not allowed', (string) $client->getResponse()->getContent());
    }

    /**
     * @dataProvider xssPayloadProvider
     */
    public function testVerifyEmailEndpointRejectsHtmlPayload(string $payload): void
    {
        $client = self::createClient();

        $client->request('POST', '/auth/verify-email', server: [
            'CONTENT_TYPE' => 'application/ld+json',
            'HTTP_ACCEPT'  => 'application/ld+json',
        ], content: json_encode([
            'token' => $payload,
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(400);
        self::assertStringContainsString('HTML content is not allowed', (string) $client->getResponse()->getContent());
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function xssPayloadProvider(): iterable
    {
        yield 'script tag' => ['<script>alert(1)</script>'];
        yield 'svg onload' => ['<svg onload=alert(1)>'];
        yield 'img onerror' => ['<img src=x onerror=alert(1)>'];
    }
}
