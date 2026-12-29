<?php

declare(strict_types=1);

// Imports cadastral units from ČÚZK, or updates them if they are already in the database.
//
//   php bin/import.php                  all tracked units, see bin/track-district.php
//   php bin/import.php 776530 740225    only these units
//   php bin/import.php --force 776530   even if the file has not changed or has lost many parcels

use App\Import\ParcelImporter;
use App\Repository\CadastralUnitRepository;

/** @var array{importer: ParcelImporter, units: CadastralUnitRepository} $services */
$services = require __DIR__ . '/../bootstrap.php';

$arguments = array_slice($_SERVER['argv'], 1);
$force = in_array('--force', $arguments, true);
$codes = array_diff($arguments, ['--force']);

foreach ($codes as $code) {
    if (preg_match('/^\d{6}$/', $code) !== 1) {
        fwrite(STDERR, "Not a six-digit cadastral unit code: $code\n");
        exit(2);
    }
}

if ($codes === []) {
    $codes = $services['units']->findTracked();
}
if ($codes === []) {
    fwrite(STDERR, "No unit is tracked yet. Run bin/track-district.php first, or name the units.\n");
    exit(2);
}

$total = count($codes);
$number = 0;
$counts = ['imported' => 0, 'unchanged' => 0, 'failed' => 0];
$startOfRun = microtime(true);

foreach ($codes as $code) {
    $start = microtime(true);
    $result = $services['importer']->import((int) $code, $force);
    $status = $result->status->value;
    $counts[$status]++;

    printf(
        "%d/%d  %d  %-9s  %s (%.1f s)\n",
        ++$number,
        $total,
        $code,
        $status,
        $result->message,
        microtime(true) - $start,
    );
}

printf(
    "Finished in %d s: %d imported, %d unchanged, %d failed\n",
    microtime(true) - $startOfRun,
    $counts['imported'],
    $counts['unchanged'],
    $counts['failed'],
);

// A scheduler recognises a failed run by an exit code other than 0.
exit($counts['failed'] > 0 ? 1 : 0);
