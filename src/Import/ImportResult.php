<?php

declare(strict_types=1);

namespace App\Import;

/** How the import of one cadastral unit ended. */
final readonly class ImportResult
{
    public function __construct(
        public ImportStatus $status,
        public string $message,
    ) {
    }
}
