<?php

declare(strict_types=1);

namespace App\Import;

use App\Domain\CadastralUnit;
use App\Repository\CadastralUnitRepository;
use App\Repository\ParcelRepository;
use PDO;
use RuntimeException;
use Throwable;

/** Brings one cadastral unit in our database up to date. Used for the first import and for updates. */
final readonly class ParcelImporter
{
    /** An update may not remove more than a fifth of the parcels, unless it is forced. */
    private const float SMALLEST_ALLOWED_SHARE = 0.8;

    public function __construct(
        private PDO $database,
        private CuzkClient $client,
        private GmlReader $reader,
        private CadastralUnitRepository $units,
        private ParcelRepository $parcels,
    ) {
    }

    /** @param bool $force import even if the file has not changed or has lost many parcels */
    public function import(int $unitCode, bool $force = false): ImportResult
    {
        if (!$this->units->lock($unitCode)) {
            return new ImportResult(ImportStatus::Failed, 'Another import of this unit is running');
        }

        try {
            return $this->update($unitCode, $force);
        } catch (RuntimeException $exception) { // includes PDOException
            return new ImportResult(ImportStatus::Failed, $exception->getMessage());
        } finally {
            $this->units->unlock($unitCode);
        }
    }

    private function update(int $unitCode, bool $force): ImportResult
    {
        $file = $this->client->download((string) $unitCode, $force ? null : $this->units->sourceEtag($unitCode));
        if ($file === null) {
            $this->units->markChecked($unitCode);

            return new ImportResult(ImportStatus::Unchanged, 'ČÚZK has no newer file');
        }

        $unit = $this->reader->readUnit($file->xmlSource());
        if ($unit->code !== $unitCode) {
            throw new RuntimeException("The file belongs to the unit {$unit->code}");
        }

        $count = $this->replace($unit, $file, $force);

        return new ImportResult(ImportStatus::Imported, "{$unit->name}, $count parcels");
    }

    /** Replaces the unit and all its parcels. Either everything is saved, or nothing. */
    private function replace(CadastralUnit $unit, DownloadedFile $file, bool $force): int
    {
        $this->database->beginTransaction();

        try {
            $oldCount = $this->parcels->countInUnit($unit->code);

            $this->units->save($unit, $file);
            $this->parcels->deleteInUnit($unit->code);
            $readCount = $this->parcels->saveAll($unit->code, $this->reader->readParcels($file->xmlSource()));

            $newCount = $this->parcels->countInUnit($unit->code);
            $this->checkCounts($readCount, $newCount, $oldCount, $force);
            $this->units->saveParcelCount($unit->code, $newCount);

            $this->database->commit();
        } catch (Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }

        return $newCount;
    }

    private function checkCounts(int $readCount, int $newCount, int $oldCount, bool $force): void
    {
        if ($newCount === 0) {
            throw new RuntimeException('The file contains no parcels');
        }
        if ($newCount !== $readCount) {
            throw new RuntimeException("The file has $readCount parcels, but $newCount were saved");
        }
        if (!$force && $newCount < $oldCount * self::SMALLEST_ALLOWED_SHARE) {
            throw new RuntimeException("Parcels fell from $oldCount to $newCount. Use --force if this is correct");
        }
    }
}
