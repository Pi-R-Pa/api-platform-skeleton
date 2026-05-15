<?php

declare(strict_types=1);

namespace App\Tests\Unit\Technical\Security;

use App\Technical\Security\XssGuard;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class XssGuardTest extends TestCase
{
    private XssGuard $guard;

    protected function setUp(): void
    {
        $this->guard = new XssGuard();
    }

    /**
     * @dataProvider legitimatePayloads
     */
    public function testLegitimateValuesPassThroughUnchanged(string $value): void
    {
        $this->assertSame($value, $this->guard->rejectHtml($value, 'field'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function legitimatePayloads(): iterable
    {
        yield 'plain email' => ['user@example.com'];
        yield 'email with plus addressing' => ['user+tag@example.com'];
        yield 'email with subdomain' => ['user@mail.example.co.uk'];
        yield 'unicode local part' => ['пользователь@example.com'];
        yield 'plain ascii name' => ['John Doe'];
        yield 'name with apostrophe' => ["O'Brien"];
        yield 'name with accents' => ['Élise Dupont'];
        yield 'empty string' => [''];
    }

    /**
     * @dataProvider htmlPayloads
     */
    public function testHtmlValuesAreRejected(string $value): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessageMatches('/Invalid value for "field"/');

        $this->guard->rejectHtml($value, 'field');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function htmlPayloads(): iterable
    {
        yield 'script tag' => ['<script>alert(1)</script>'];
        yield 'img with onerror' => ['<img src=x onerror="alert(1)">'];
        yield 'bare anchor' => ['<a href="evil">click</a>'];
        yield 'text with embedded tag' => ['hello <b>world</b>'];
        yield 'self-closing tag' => ['<br/>'];
    }
}
