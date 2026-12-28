<?php

declare(strict_types=1);

namespace App\Repository;

use App\Import\UnitListRow;
use PDO;

/** Saves the unit list into region, district, municipality and cadastral_unit. */
final readonly class UnitListRepository
{
    public function __construct(private PDO $database)
    {
    }

    /**
     * Must run inside a transaction. Returns the number of rows.
     *
     * @param iterable<UnitListRow> $rows
     */
    public function save(iterable $rows): int
    {
        // The list goes into a temporary table first. PostgreSQL then picks each level out of it.
        $this->database->exec(<<<'SQL'
            CREATE TEMPORARY TABLE unit_list (
                unit_code integer, unit_name text,
                municipality_code integer, municipality_name text,
                district_code integer, district_name text,
                region_code integer, region_name text
            ) ON COMMIT DROP
            SQL);

        $count = $this->fillTemporaryTable($rows);

        // From the top down, because each level refers to the one above it.
        $this->database->exec(<<<'SQL'
            INSERT INTO region (code, name)
            SELECT DISTINCT region_code, region_name FROM unit_list
            ON CONFLICT (code) DO UPDATE SET name = excluded.name
            SQL);

        $this->database->exec(<<<'SQL'
            INSERT INTO district (code, name, region_code)
            SELECT DISTINCT district_code, district_name, region_code FROM unit_list
            WHERE district_code IS NOT NULL
            ON CONFLICT (code) DO UPDATE SET name = excluded.name, region_code = excluded.region_code
            SQL);

        $this->database->exec(<<<'SQL'
            INSERT INTO municipality (code, name, district_code, region_code)
            SELECT DISTINCT municipality_code, municipality_name, district_code, region_code FROM unit_list
            ON CONFLICT (code) DO UPDATE SET
                name = excluded.name,
                district_code = excluded.district_code,
                region_code = excluded.region_code
            SQL);

        // An imported unit keeps its outline, parcels and dates: only the two listed columns change.
        $this->database->exec(<<<'SQL'
            INSERT INTO cadastral_unit (code, name, municipality_code)
            SELECT unit_code, unit_name, municipality_code FROM unit_list
            ON CONFLICT (code) DO UPDATE SET
                name = excluded.name,
                municipality_code = excluded.municipality_code
            SQL);

        return $count;
    }

    /** @param iterable<UnitListRow> $rows */
    private function fillTemporaryTable(iterable $rows): int
    {
        $statement = $this->database->prepare(<<<'SQL'
            INSERT INTO unit_list VALUES (
                :unit_code, :unit_name, :municipality_code, :municipality_name,
                :district_code, :district_name, :region_code, :region_name
            )
            SQL);

        $count = 0;
        foreach ($rows as $row) {
            $statement->execute([
                'unit_code' => $row->unitCode,
                'unit_name' => $row->unitName,
                'municipality_code' => $row->municipalityCode,
                'municipality_name' => $row->municipalityName,
                'district_code' => $row->districtCode,
                'district_name' => $row->districtName,
                'region_code' => $row->regionCode,
                'region_name' => $row->regionName,
            ]);
            $count++;
        }

        return $count;
    }
}
