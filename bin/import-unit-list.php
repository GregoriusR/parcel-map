<?php

declare(strict_types=1);

// Loads all cadastral units of the country with their municipality, district and region.
// Downloads one small file and no parcels. Can be repeated at any time:
//
//   php bin/import-unit-list.php

use App\Import\UnitListImporter;

/** @var array{unitListImporter: UnitListImporter} $services */
$services = require __DIR__ . '/../bootstrap.php';

try {
    printf("%d cadastral units listed\n", $services['unitListImporter']->import());
} catch (RuntimeException $exception) { // includes PDOException
    fwrite(STDERR, "The unit list was not imported: {$exception->getMessage()}\n");
    exit(1);
}
