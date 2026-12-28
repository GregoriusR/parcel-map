<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Import\UnitListReader;
use App\Import\UnitListRow;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class UnitListReaderTest extends TestCase
{
    // The header and two rows are copied from the ČÚZK list of 28 December 2026.
    private const string HEADER = 'KRAJ_KOD;KRAJ_NAZEV;OKRES_KOD;NUTS4;OKRES_NAZEV;OBEC_KOD;OBEC_NAZEV;KU_KOD;KU_PRAC;KU_NAZEV;MAPA;CISELNA_RADA;PLATNOST_OD;PLATNOST_DO;PRARES_KOD;PRARES_NAZEV;POZNAMKA';
    private const string VALDICE = '86;Královéhradecký kraj;3604;CZ0522;Jičín;573701;Valdice;776530;208;Valdice;K;2;18.12.1997;;604;Katastrální úřad pro Královéhradecký kraj, Katastrální pracoviště Jičín;';
    private const string PRAGUE = '19;Hlavní město Praha;;;;554782;Praha;602582;24;Benice;D;1;01.10.1991;;101;Katastrální úřad pro hlavní město Prahu, Katastrální pracoviště Praha;';

    private string $path;

    protected function setUp(): void
    {
        $this->path = (string) tempnam(sys_get_temp_dir(), 'unit-list');
    }

    protected function tearDown(): void
    {
        unlink($this->path);
    }

    public function testReadsAUnitWithAllLevelsAboveIt(): void
    {
        self::assertEquals(
            [new UnitListRow(776530, 'Valdice', 573701, 'Valdice', 3604, 'Jičín', 86, 'Královéhradecký kraj')],
            $this->read(self::HEADER, self::VALDICE),
        );
    }

    public function testPragueHasNoDistrict(): void
    {
        $row = $this->read(self::HEADER, self::PRAGUE)[0];

        self::assertNull($row->districtCode);
        self::assertNull($row->districtName);
        self::assertSame(19, $row->regionCode);
    }

    public function testRefusesAMissingColumn(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing value: KU_KOD');

        $this->read(str_replace('KU_KOD', 'CODE', self::HEADER), self::VALDICE);
    }

    public function testRefusesAnIncompleteRow(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('different number of columns');

        $this->read(self::HEADER, '86;Královéhradecký kraj;3604');
    }

    /** @return list<UnitListRow> */
    private function read(string ...$lines): array
    {
        // ČÚZK's file is in Windows-1250, the test is written in UTF-8.
        file_put_contents($this->path, iconv('UTF-8', 'CP1250', implode("\r\n", $lines) . "\r\n"));

        return iterator_to_array(new UnitListReader()->read($this->path), false);
    }
}
