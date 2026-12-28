<?php

declare(strict_types=1);

// Usage: php bin/import.php 776530

use App\Import\CuzkClient;

/** @var array{client: CuzkClient} $services */
$services = require __DIR__ . '/../bootstrap.php';

$unitCode = (int) ($_SERVER['argv'][1] ?? 776530); // Valdice

$file = $services['client']->download($unitCode);
if ($file !== null) {
    printf("Saved %s, version %s\n", $file->path, $file->etag ?? 'unknown');
}
