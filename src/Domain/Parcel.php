<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

final readonly class Parcel
{
    /** @param ?string $shape MULTIPOLYGON text, longitude first, EPSG:4258. Null if ČÚZK has no digital shape */
    public function __construct(
        public int $id,
        public string $label,
        public int $areaM2,
        public LandType $landType,
        public ?string $landUse,
        public DateTimeImmutable $changedOn,
        public ?string $shape,
    ) {
    }
}
