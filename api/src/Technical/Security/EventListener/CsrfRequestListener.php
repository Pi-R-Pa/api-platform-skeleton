<?php

declare(strict_types=1);

namespace App\Technical\Security\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Validates CSRF tokens for all non-safe HTTP methods.
 *
 * Uses the Double Submit Cookie pattern: the client must send the same
 * token as both a cookie and a custom X-CSRF-Token header.
 * Cross-origin requests cannot read or forge this header (same-origin policy).
 */
#[AsEventListener(event: 'kernel.request', priority: 10)]
final class CsrfRequestListener
{
    public const CSRF_HEADER = 'X-CSRF-Token';
    public const CSRF_COOKIE = 'csrf_token';

    /** HTTP methods that do not mutate state and do not require CSRF protection. */
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS', 'TRACE'];

    /**
     * Public endpoints that use no session/cookie authentication.
     * CSRF is not a threat here since there are no auto-sent credentials to hijack.
     */
    private const EXCLUDED_PATHS = [
        '/auth/token',
        '/auth/register',
        '/auth/verify-email',
        '/auth/token/refresh',
        '/auth/sso/google',
        '/auth/sso/microsoft',
    ];

    public function __construct(
        #[Autowire(param: 'csrf.protection.enabled')]
        private readonly bool $enabled = true,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$this->enabled) {
            return;
        }

        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return;
        }

        if (in_array($request->getPathInfo(), self::EXCLUDED_PATHS, true)) {
            return;
        }

        $cookieToken = $request->cookies->get(self::CSRF_COOKIE);
        $headerToken = $request->headers->get(self::CSRF_HEADER);

        if (null === $cookieToken || '' === $cookieToken) {
            throw new AccessDeniedHttpException('Missing CSRF token.');
        }

        if (null === $headerToken || '' === $headerToken) {
            throw new AccessDeniedHttpException('Missing CSRF token header.');
        }

        if (!hash_equals($cookieToken, $headerToken)) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }
    }
}
