<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Domain\LandType;
use App\Domain\Parcel;
use App\Import\GmlReader;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class GmlReaderTest extends TestCase
{
    /** The unit and two real parcels cut out of the Valdice file. */
    private const string SAMPLE = __DIR__ . '/valdice-sample.xml';

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->temporaryFiles);
    }

    public function testReadsTheUnit(): void
    {
        $unit = new GmlReader()->readUnit(self::SAMPLE);

        self::assertSame(776530, $unit->code);
        self::assertSame('Valdice', $unit->name);
        self::assertStringStartsWith('MULTIPOLYGON(((15.378983 50.4552928, ', $unit->shape);
    }

    public function testReadsABuildingParcel(): void
    {
        $parcel = $this->parcels(self::SAMPLE)[0];

        self::assertSame(97434154010, $parcel->id);
        self::assertSame('st. 466', $parcel->label);
        self::assertSame(26, $parcel->areaM2);
        self::assertSame(LandType::BuiltUpArea, $parcel->landType);
        self::assertNull($parcel->landUse);
        self::assertSame('2026-05-13', $parcel->changedOn->format('Y-m-d'));
    }

    public function testKeepsTheHoleAndPutsLongitudeFirst(): void
    {
        $parcel = $this->parcels(self::SAMPLE)[1];

        self::assertSame('89/5', $parcel->label);
        self::assertNotNull($parcel->landUse);
        self::assertSame(
            'MULTIPOLYGON(('
            . '(15.3847419 50.4521326, 15.38449 50.4522207, 15.3842262 50.4519278, 15.3844773 50.4518379, 15.3847419 50.4521326), '
            . '(15.3846382 50.4521069, 15.3845483 50.4520024, 15.3844235 50.4520467, 15.3845136 50.4521514, 15.3846382 50.4521069)'
            . '))',
            $parcel->shape,
        );
    }

    public function testUsesTheCzechDateNotTheUtcDate(): void
    {
        $source = $this->changedSample('2026-05-13T07:27:12Z', '2026-05-13T22:30:00Z');

        self::assertSame('2026-05-14', $this->parcels($source)[0]->changedOn->format('Y-m-d'));
    }

    public function testReportsAFileThatEndsTooEarly(): void
    {
        $source = $this->changedSample('</base:SpatialDataSet>', '');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Damaged XML');
        $this->parcels($source);
    }

    public function testReportsAnUnknownLandType(): void
    {
        $source = $this->changedSample('LandTypeValue/BuiltUpArea', 'LandTypeValue/Moon');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown land type: Moon');
        $this->parcels($source);
    }

    /** @return list<Parcel> */
    private function parcels(string $source): array
    {
        return iterator_to_array(new GmlReader()->readParcels($source), preserve_keys: false);
    }

    /** Copies the sample with one piece of text replaced and returns the path of the copy. */
    private function changedSample(string $search, string $replacement): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'gml');
        $this->temporaryFiles[] = $path;
        file_put_contents($path, str_replace($search, $replacement, (string) file_get_contents(self::SAMPLE)));

        return $path;
    }
}
