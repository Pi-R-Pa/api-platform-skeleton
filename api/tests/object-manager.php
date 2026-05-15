<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$kernel = new App\Kernel($_SERVER['APP_ENV'] ?? 'test', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();

return $kernel->getContainer()->get('doctrine')->getManager();
