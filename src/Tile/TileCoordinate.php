<?php

declare(strict_types=1);

namespace App\Tile;

/** The address of one map square: zoom level, column from the west, row from the north. */
final readonly class TileCoordinate
{
    /** Closer than this, the map enlarges the tiles of this zoom. */
    public const int MAX_ZOOM = 16;

    private function __construct(
        public int $z,
        public int $x,
        public int $y,
    ) {
    }

    /** Turns the three texts from the URL into numbers. Returns null if no such square exists. */
    public static function fromText(string $z, string $x, string $y): ?self
    {
        foreach ([$z, $x, $y] as $text) {
            // At most five digits are needed. No leading zeros, so each tile has only one address.
            if (preg_match('/^(0|[1-9]\d{0,4})$/D', $text) !== 1) {
                return null;
            }
        }

        if ((int) $z > self::MAX_ZOOM) {
            return null;
        }

        // Zoom z has 2^z columns and 2^z rows, numbered from 0.
        $size = 2 ** (int) $z;

        return (int) $x < $size && (int) $y < $size ? new self((int) $z, (int) $x, (int) $y) : null;
    }
}
