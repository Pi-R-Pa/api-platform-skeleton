<?php

declare(strict_types=1);

namespace App\Technical\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;

#[AsEventListener(event: 'kernel.exception', priority: 100)]
final class ExceptionNormalizer
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        // Unwrap HandlerFailedException to expose the real domain exception
        if ($exception instanceof HandlerFailedException && $exception->getPrevious()) {
            $event->setThrowable($exception->getPrevious());
        }
    }
}
