<?php

declare(strict_types=1);

namespace App\Repository;

use App\Tile\TileCoordinate;
use PDO;

/** The SQL that turns stored shapes into map tiles. */
final readonly class TileRepository
{
    /** Further out, a parcel is too small to see, so the tile holds cadastral units instead. */
    private const int FIRST_PARCEL_ZOOM = 13;

    public function __construct(private PDO $database)
    {
    }

    /** Time of the last import in microseconds, or 0 if there was none. A new number means new data. */
    public function dataVersion(): int
    {
        $statement = $this->database->prepare(
            'SELECT coalesce(extract(epoch FROM max(imported_at)) * 1000000, 0)::bigint FROM cadastral_unit',
        );
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /** Returns a binary vector tile. It is empty if nothing lies in the square. */
    public function build(TileCoordinate $tile): string
    {
        // ST_TileEnvelope: the square as a shape. &&: whose bounding box touches it, found by the index.
        // ST_AsMVTGeom: cut the shape at the edge, convert it to the tile's grid. ST_AsMVT: pack all rows.
        $sql = $tile->z < self::FIRST_PARCEL_ZOOM
            ? <<<'SQL'
                WITH tile AS (SELECT ST_TileEnvelope(:z, :x, :y) AS square)
                SELECT ST_AsMVT(shape, 'units', 4096, 'geom', 'code')
                FROM (
                    SELECT u.code, u.name, ST_AsMVTGeom(u.geom, tile.square) AS geom
                    FROM cadastral_unit u
                    JOIN tile ON u.geom && tile.square
                ) shape
                SQL
            : <<<'SQL'
                WITH tile AS (SELECT ST_TileEnvelope(:z, :x, :y) AS square)
                SELECT ST_AsMVT(shape, 'parcels', 4096, 'geom', 'id')
                FROM (
                    SELECT p.id, p.label, p.land_type, p.area_m2, ST_AsMVTGeom(p.geom, tile.square) AS geom
                    FROM parcel p
                    JOIN tile ON p.geom && tile.square
                ) shape
                SQL;

        $statement = $this->database->prepare($sql);
        $statement->execute(['z' => $tile->z, 'x' => $tile->x, 'y' => $tile->y]);

        // PDO hands over binary columns as an open stream, not as text.
        /** @var mixed $content */
        $content = $statement->fetchColumn();

        return is_resource($content) ? (string) stream_get_contents($content) : '';
    }
}
