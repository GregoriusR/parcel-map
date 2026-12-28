<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Parcel;
use PDO;

/** All SQL for the table parcel. */
final readonly class ParcelRepository
{
    public function __construct(private PDO $database)
    {
    }

    /**
     * One parcel with the names of everything it lies in, or null if we do not have it.
     *
     * @return ?array<string, mixed>
     */
    public function findDetails(int $id): ?array
    {
        // LEFT JOIN keeps the parcel in the result when a level is missing: Prague has no district,
        // and a unit has no municipality until bin/import-unit-list.php has run.
        $statement = $this->database->prepare(<<<'SQL'
            SELECT p.id, p.label, p.area_m2, p.land_type, p.land_use, p.changed_on,
                   u.name AS cadastral_unit,
                   m.name AS municipality,
                   d.name AS district,
                   r.name AS region
            FROM parcel p
            JOIN cadastral_unit u ON u.code = p.cadastral_unit_code
            LEFT JOIN municipality m ON m.code = u.municipality_code
            LEFT JOIN district d ON d.code = m.district_code
            LEFT JOIN region r ON r.code = m.region_code
            WHERE p.id = :id
            SQL);
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function countInUnit(int $unitCode): int
    {
        $statement = $this->database->prepare('SELECT count(*) FROM parcel WHERE cadastral_unit_code = :unit_code');
        $statement->execute(['unit_code' => $unitCode]);

        return (int) $statement->fetchColumn();
    }

    public function deleteInUnit(int $unitCode): void
    {
        $this->database->prepare('DELETE FROM parcel WHERE cadastral_unit_code = :unit_code')
            ->execute(['unit_code' => $unitCode]);
    }

    /**
     * Saves the parcels one by one and returns how many there were.
     *
     * @param iterable<Parcel> $parcels
     */
    public function saveAll(int $unitCode, iterable $parcels): int
    {
        // Prepared once, executed for every parcel. ON CONFLICT matters if ČÚZK moves a parcel
        // to another unit: its old row still exists there, and a plain INSERT would fail.
        $statement = $this->database->prepare(<<<'SQL'
            INSERT INTO parcel (id, cadastral_unit_code, label, area_m2, land_type, land_use, changed_on, geom)
            VALUES (:id, :unit_code, :label, :area_m2, :land_type, :land_use, :changed_on,
                    ST_Transform(ST_GeomFromText(:shape, 4258), 3857))
            ON CONFLICT (id) DO UPDATE SET
                cadastral_unit_code = excluded.cadastral_unit_code,
                label = excluded.label,
                area_m2 = excluded.area_m2,
                land_type = excluded.land_type,
                land_use = excluded.land_use,
                changed_on = excluded.changed_on,
                geom = excluded.geom
            SQL);

        $count = 0;
        foreach ($parcels as $parcel) {
            $statement->execute([
                'id' => $parcel->id,
                'unit_code' => $unitCode,
                'label' => $parcel->label,
                'area_m2' => $parcel->areaM2,
                'land_type' => $parcel->landType->value,
                'land_use' => $parcel->landUse,
                'changed_on' => $parcel->changedOn->format('Y-m-d'),
                'shape' => $parcel->shape,
            ]);
            $count++;
        }

        return $count;
    }
}
