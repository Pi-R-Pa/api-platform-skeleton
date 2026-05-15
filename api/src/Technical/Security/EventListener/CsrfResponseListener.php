<?php

declare(strict_types=1);

namespace App\Technical\Security\EventListener;

use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Sets a CSRF token cookie on every main request response.
 *
 * The cookie is NOT httpOnly so that the JavaScript client can read it
 * and include its value in the X-CSRF-Token request header (Double Submit Cookie pattern).
 *
 * Security attributes:
 *   - Secure: transmitted over HTTPS only
 *   - SameSite=Strict: blocks all cross-site requests
 *   - Path=/: valid for the entire application
 */
#[AsEventListener(event: 'kernel.response')]
final class CsrfResponseListener
{
    private const COOKIE_TTL_SECONDS = 86400; // 24 hours

    public function __construct(
        #[Autowire(param: 'csrf.protection.enabled')]
        private readonly bool $enabled = true,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if (!$this->enabled) {
            return;
        }

        if (!$event->isMainRequest()) {
            return;
        }

        // Do not overwrite an existing valid token to avoid invalidating in-flight requests.
        if ($event->getRequest()->cookies->has(CsrfRequestListener::CSRF_COOKIE)) {
            return;
        }

        $token = bin2hex(random_bytes(32));

        $event->getResponse()->headers->setCookie(
            Cookie::create(CsrfRequestListener::CSRF_COOKIE)
                ->withValue($token)
                ->withExpires(new DateTimeImmutable(sprintf('+%d seconds', self::COOKIE_TTL_SECONDS)))
                ->withPath('/')
                ->withSecure(true)
                ->withHttpOnly(false)
                ->withSameSite(Cookie::SAMESITE_STRICT),
        );
    }
}
