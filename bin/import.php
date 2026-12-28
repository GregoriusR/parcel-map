<?php

declare(strict_types=1);

// Usage: php bin/import.php 776530

use App\Import\CuzkClient;
use App\Import\GmlReader;

/** @var array{client: CuzkClient, reader: GmlReader} $services */
$services = require __DIR__ . '/../bootstrap.php';

$unitCode = (int) ($_SERVER['argv'][1] ?? 776530); // Valdice

$file = $services['client']->download($unitCode);
if ($file !== null) {
    $unit = $services['reader']->readUnit($file->xmlSource());
    $count = iterator_count($services['reader']->readParcels($file->xmlSource()));
    printf("%d %s: read %d parcels\n", $unit->code, $unit->name, $count);
}
