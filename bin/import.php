<?php

declare(strict_types=1);

// Imports cadastral units from ČÚZK, or updates them if they are already in the database.
//
//   php bin/import.php                  all units from config/cadastral-units.php
//   php bin/import.php 776530 740225    only these units
//   php bin/import.php --force 776530   even if the file has not changed or has lost many parcels

use App\Import\ImportStatus;
use App\Import\ParcelImporter;

/** @var array{importer: ParcelImporter} $services */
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
    $codes = require __DIR__ . '/../config/cadastral-units.php';
}

$failed = false;
foreach ($codes as $code) {
    $start = microtime(true);
    $result = $services['importer']->import((int) $code, $force);
    printf("%d  %-9s  %s (%.1f s)\n", $code, $result->status->value, $result->message, microtime(true) - $start);

    $failed = $failed || $result->status === ImportStatus::Failed;
}

// A scheduler recognises a failed run by an exit code other than 0.
exit($failed ? 1 : 0);
