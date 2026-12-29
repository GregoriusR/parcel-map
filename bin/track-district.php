<?php

declare(strict_types=1);

// Marks all cadastral units of one district as tracked. Downloads nothing:
// bin/import.php then imports the marked units. Can be repeated without harm.
//
//   php bin/track-district.php 3604     Jičín

use App\Repository\CadastralUnitRepository;

/** @var array{units: CadastralUnitRepository} $services */
$services = require __DIR__ . '/../bootstrap.php';

$code = $_SERVER['argv'][1] ?? '';
if (preg_match('/^\d{4}$/', $code) !== 1) {
    fwrite(STDERR, "Give the four-digit code of a district, for example 3604 for Jičín\n");
    exit(2);
}

$count = $services['units']->trackDistrict((int) $code);
if ($count === 0) {
    fwrite(STDERR, "No units found in district $code. Is the code right, and has bin/import-unit-list.php run?\n");
    exit(1);
}

echo "$count cadastral units of district $code are tracked. Import them with bin/import.php\n";
