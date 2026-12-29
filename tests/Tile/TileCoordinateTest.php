<?php

declare(strict_types=1);

namespace App\Tests\Tile;

use App\Tile\TileCoordinate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TileCoordinateTest extends TestCase
{
    public function testReadsARealTile(): void
    {
        $tile = TileCoordinate::fromText('14', '8890', '5525');

        self::assertNotNull($tile);
        self::assertSame([14, 8890, 5525], [$tile->z, $tile->x, $tile->y]);
    }

    public function testAcceptsTheLastColumnAndRow(): void
    {
        self::assertNotNull(TileCoordinate::fromText('0', '0', '0'));
        self::assertNotNull(TileCoordinate::fromText('16', '65535', '65535'));
    }

    #[DataProvider('impossibleTiles')]
    public function testRefusesAnImpossibleTile(string $z, string $x, string $y): void
    {
        self::assertNull(TileCoordinate::fromText($z, $x, $y));
    }

    /** @return array<string, array{string, string, string}> */
    public static function impossibleTiles(): array
    {
        return [
            'zoom 2 has only columns 0 to 3' => ['2', '4', '0'],
            'zoom 2 has only rows 0 to 3' => ['2', '0', '4'],
            'zoom too high' => ['17', '0', '0'],
            'negative' => ['2', '-1', '0'],
            'not a number' => ['2', 'a', '0'],
            'leading zero' => ['2', '01', '0'],
            'far too long' => ['2', '99999999999999999999', '0'],
        ];
    }
}
