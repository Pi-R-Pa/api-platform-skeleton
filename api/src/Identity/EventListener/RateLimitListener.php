<?php

declare(strict_types=1);

namespace App\Identity\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

#[AsEventListener(event: 'kernel.request')]
final class RateLimitListener
{
    private const LIMITS = [
        '/auth/token'    => ['limiter' => 'login',        'message' => 'Too many login attempts. Please try again later.'],
        '/auth/register' => ['limiter' => 'registration', 'message' => 'Too many registration attempts. Please try again later.'],
    ];

    public function __construct(
        private readonly RateLimiterFactoryInterface $loginLimiter,
        private readonly RateLimiterFactoryInterface $registrationLimiter,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if ('POST' !== $request->getMethod()) {
            return;
        }

        $config = self::LIMITS[$request->getPathInfo()] ?? null;

        if (null === $config) {
            return;
        }

        $limiterFactory = 'login' === $config['limiter'] ? $this->loginLimiter : $this->registrationLimiter;
        $clientId       = $request->getClientIp() ?? $request->headers->get('User-Agent', 'unknown');

        if (!$limiterFactory->create($clientId)->consume(1)->isAccepted()) {
            throw new TooManyRequestsHttpException(message: $config['message']);
        }
    }
}
