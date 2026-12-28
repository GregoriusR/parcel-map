<?php

declare(strict_types=1);

// Usage: php bin/import.php 776530

use App\Import\ParcelImporter;

/** @var array{importer: ParcelImporter} $services */
$services = require __DIR__ . '/../bootstrap.php';

$unitCode = (int) ($_SERVER['argv'][1] ?? 776530); // Valdice

$count = $services['importer']->import($unitCode);
printf("%d: %d parcels are in the database\n", $unitCode, $count);
