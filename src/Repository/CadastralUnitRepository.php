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

    public function save(CadastralUnit $unit, DownloadedFile $file): void
    {
        $this->database->prepare(<<<'SQL'
            INSERT INTO cadastral_unit (code, name, geom, source_etag, source_modified_at)
            VALUES (:code, :name, ST_Transform(ST_GeomFromText(:shape, 4258), 3857), :etag, :modified_at)
            ON CONFLICT (code) DO UPDATE SET
                name = excluded.name,
                geom = excluded.geom,
                source_etag = excluded.source_etag,
                source_modified_at = excluded.source_modified_at,
                imported_at = now(),
                checked_at = now()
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
}
