<?php

declare(strict_types=1);

namespace App\Technical\Test\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;

final class CsrfProbeController
{
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['ok' => true]);
    }
}
