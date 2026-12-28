<?php

declare(strict_types=1);

namespace App\Import;

use App\Repository\UnitListRepository;
use PDO;
use RuntimeException;
use Throwable;

/** Brings regions, districts, municipalities and the list of cadastral units up to date. Imports no parcels. */
final readonly class UnitListImporter
{
    private const string FILE_NAME = 'SC_SEZNAMKUKRA_DOTAZ';

    public function __construct(
        private PDO $database,
        private CuzkClient $client,
        private UnitListReader $reader,
        private UnitListRepository $unitList,
    ) {
    }

    /** Returns the number of listed units. Either the whole list is saved, or nothing. */
    public function import(): int
    {
        $file = $this->client->download(self::FILE_NAME)
            ?? throw new RuntimeException('ČÚZK did not send the unit list');

        $this->database->beginTransaction();

        try {
            $count = $this->unitList->save($this->reader->read($file->csvSource()));
            if ($count === 0) {
                throw new RuntimeException('The unit list contains no units');
            }

            $this->database->commit();
        } catch (Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }

        return $count;
    }
}
