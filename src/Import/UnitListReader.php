<?php

declare(strict_types=1);

namespace App\Import;

use Generator;
use RuntimeException;

/** Reads ČÚZK's list of all cadastral units: a CSV file with semicolons, in the encoding Windows-1250. */
final readonly class UnitListReader
{
    /** @return Generator<int, UnitListRow> */
    public function read(string $source): Generator
    {
        $file = @fopen($source, 'rb'); // "@" because we report the error ourselves
        if ($file === false) {
            throw new RuntimeException("Cannot open $source");
        }

        try {
            $header = $this->line($file) ?? throw new RuntimeException('The unit list is empty');

            while (($values = $this->line($file)) !== null) {
                if (count($values) !== count($header)) {
                    throw new RuntimeException('The unit list has a row with a different number of columns');
                }

                // Values are found by column name, so a new or moved column does no harm.
                yield $this->row(array_combine($header, $values));
            }
        } finally {
            fclose($file);
        }
    }

    /**
     * @phpstan-impure each call returns the next line
     * @param resource $file
     * @return ?list<string> null at the end of the file
     */
    private function line($file): ?array
    {
        $values = fgetcsv($file, separator: ';', escape: '');

        return $values === false
            ? null
            : array_map(fn (?string $value) => (string) iconv('CP1250', 'UTF-8', (string) $value), $values);
    }

    /** @param array<string, string> $values */
    private function row(array $values): UnitListRow
    {
        $hasDistrict = ($values['OKRES_KOD'] ?? '') !== '';

        return new UnitListRow(
            unitCode: $this->code($values, 'KU_KOD'),
            unitName: $this->text($values, 'KU_NAZEV'),
            municipalityCode: $this->code($values, 'OBEC_KOD'),
            municipalityName: $this->text($values, 'OBEC_NAZEV'),
            districtCode: $hasDistrict ? $this->code($values, 'OKRES_KOD') : null,
            districtName: $hasDistrict ? $this->text($values, 'OKRES_NAZEV') : null,
            regionCode: $this->code($values, 'KRAJ_KOD'),
            regionName: $this->text($values, 'KRAJ_NAZEV'),
        );
    }

    /** @param array<string, string> $values */
    private function code(array $values, string $column): int
    {
        $text = $this->text($values, $column);
        if (!ctype_digit($text)) {
            throw new RuntimeException("Unexpected code in $column: $text");
        }

        return (int) $text;
    }

    /** @param array<string, string> $values */
    private function text(array $values, string $column): string
    {
        $text = $values[$column] ?? '';
        if ($text === '') {
            throw new RuntimeException("Missing value: $column");
        }

        return $text;
    }
}
