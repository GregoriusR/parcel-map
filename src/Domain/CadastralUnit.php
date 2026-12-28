<?php

declare(strict_types=1);

namespace App\Domain;

/** Katastrální území. */
final readonly class CadastralUnit
{
    /** @param string $shape MULTIPOLYGON text, longitude first, EPSG:4258 */
    public function __construct(
        public int $code,
        public string $name,
        public string $shape,
    ) {
    }
}
