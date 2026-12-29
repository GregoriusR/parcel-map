<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\CadastralUnit;
use App\Import\DownloadedFile;
use DateTimeInterface;
use PDO;

/** All SQL for the table cadastral_unit. */
final readonly class CadastralUnitRepository
{
    public function __construct(private PDO $database)
    {
    }

    /** Version mark of the file we imported last time, or null if there was none. */
    public function sourceEtag(int $code): ?string
    {
        $statement = $this->database->prepare('SELECT source_etag FROM cadastral_unit WHERE code = :code');
        $statement->execute(['code' => $code]);
        $etag = $statement->fetchColumn();

        return is_string($etag) ? $etag : null;
    }

    /**
     * The units whose parcels we hold, with the box around each one in degrees.
     *
     * @return array<array<string, mixed>>
     */
    public function findImported(): array
    {
        // ST_Envelope is the smallest box around the shape. The map library expects degrees (EPSG:4326).
        $statement = $this->database->prepare(<<<'SQL'
            SELECT code, name, parcel_count,
                   ST_XMin(box) AS west, ST_YMin(box) AS south, ST_XMax(box) AS east, ST_YMax(box) AS north
            FROM (
                SELECT code, name, parcel_count, ST_Transform(ST_Envelope(geom), 4326) AS box
                FROM cadastral_unit
                WHERE imported_at IS NOT NULL
            ) unit
            ORDER BY name
            SQL);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Codes of the units we keep up to date.
     *
     * @return array<int>
     */
    public function findTracked(): array
    {
        $statement = $this->database->prepare('SELECT code FROM cadastral_unit WHERE is_tracked ORDER BY name, code');
        $statement->execute();

        return array_map(intval(...), $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Marks all units of a district as tracked. Returns how many units the district has. */
    public function trackDistrict(int $districtCode): int
    {
        $statement = $this->database->prepare(<<<'SQL'
            UPDATE cadastral_unit
            SET is_tracked = true
            FROM municipality
            WHERE municipality.code = cadastral_unit.municipality_code
              AND municipality.district_code = :district
            SQL);
        $statement->execute(['district' => $districtCode]);

        return $statement->rowCount();
    }

    /** From now on we hold parcels of this unit, so it also becomes a tracked one. */
    public function save(CadastralUnit $unit, DownloadedFile $file): void
    {
        $this->database->prepare(<<<'SQL'
            INSERT INTO cadastral_unit
                (code, name, geom, source_etag, source_modified_at, imported_at, checked_at, is_tracked)
            VALUES (:code, :name, ST_Transform(ST_GeomFromText(:shape, 4258), 3857), :etag, :modified_at,
                    now(), now(), true)
            ON CONFLICT (code) DO UPDATE SET
                name = excluded.name,
                geom = excluded.geom,
                source_etag = excluded.source_etag,
                source_modified_at = excluded.source_modified_at,
                imported_at = excluded.imported_at,
                checked_at = excluded.checked_at,
                is_tracked = excluded.is_tracked
            SQL)->execute([
            'code' => $unit->code,
            'name' => $unit->name,
            'shape' => $unit->shape,
            'etag' => $file->etag,
            'modified_at' => $file->modifiedAt?->format(DateTimeInterface::ATOM),
        ]);
    }

    public function saveParcelCount(int $code, int $count): void
    {
        $this->database->prepare('UPDATE cadastral_unit SET parcel_count = :count WHERE code = :code')
            ->execute(['code' => $code, 'count' => $count]);
    }

    /** We asked ČÚZK and our copy is still the current one. */
    public function markChecked(int $code): void
    {
        $this->database->prepare('UPDATE cadastral_unit SET checked_at = now() WHERE code = :code')
            ->execute(['code' => $code]);
    }

    /**
     * Reserves the unit for one import. Returns false if another import holds it.
     * PostgreSQL frees the lock by itself if the program crashes.
     */
    public function lock(int $code): bool
    {
        $statement = $this->database->prepare('SELECT pg_try_advisory_lock(:code)');
        $statement->execute(['code' => $code]);

        return (bool) $statement->fetchColumn();
    }

    public function unlock(int $code): void
    {
        $this->database->prepare('SELECT pg_advisory_unlock(:code)')->execute(['code' => $code]);
    }
}
