<?php

declare(strict_types=1);

namespace App\Import;

/** One row of ČÚZK's list: a cadastral unit and everything above it. */
final readonly class UnitListRow
{
    public function __construct(
        public int $unitCode,
        public string $unitName,
        public int $municipalityCode,
        public string $municipalityName,
        public ?int $districtCode, // null for Prague
        public ?string $districtName,
        public int $regionCode,
        public string $regionName,
    ) {
    }
}
