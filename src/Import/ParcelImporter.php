<?php

declare(strict_types=1);

namespace App\Import;

use App\Domain\CadastralUnit;
use App\Repository\CadastralUnitRepository;
use App\Repository\ParcelRepository;
use PDO;
use RuntimeException;
use Throwable;

/** Brings one cadastral unit in our database up to date. */
final readonly class ParcelImporter
{
    public function __construct(
        private PDO $database,
        private CuzkClient $client,
        private GmlReader $reader,
        private CadastralUnitRepository $units,
        private ParcelRepository $parcels,
    ) {
    }

    /** Returns the number of parcels in the unit. */
    public function import(int $unitCode): int
    {
        $file = $this->client->download($unitCode) ?? throw new RuntimeException('Nothing was downloaded');

        $unit = $this->reader->readUnit($file->xmlSource());
        if ($unit->code !== $unitCode) {
            throw new RuntimeException("The file belongs to the unit {$unit->code}");
        }

        return $this->replace($unit, $file);
    }

    /** Replaces the unit and all its parcels. Either everything is saved, or nothing. */
    private function replace(CadastralUnit $unit, DownloadedFile $file): int
    {
        $this->database->beginTransaction();

        try {
            $this->units->save($unit, $file);
            $this->parcels->deleteInUnit($unit->code);
            $readCount = $this->parcels->saveAll($unit->code, $this->reader->readParcels($file->xmlSource()));

            $newCount = $this->parcels->countInUnit($unit->code);
            if ($newCount !== $readCount) {
                throw new RuntimeException("The file has $readCount parcels, but $newCount were saved");
            }
            $this->units->saveParcelCount($unit->code, $newCount);

            $this->database->commit();
        } catch (Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }

        return $newCount;
    }
}
