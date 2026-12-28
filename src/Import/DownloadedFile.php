<?php

declare(strict_types=1);

namespace App\Import;

use DateTimeImmutable;

/** One ZIP file from ČÚZK on our disk, with the version it had on their server. */
final readonly class DownloadedFile
{
    public function __construct(
        public string $path,
        public ?string $etag,
        public ?DateTimeImmutable $modifiedAt,
    ) {
    }

    public function xmlSource(): string
    {
        return $this->source('xml');
    }

    public function csvSource(): string
    {
        return $this->source('csv');
    }

    /** The file inside the ZIP. PHP reads it through zip:// without unpacking it to the disk. */
    private function source(string $extension): string
    {
        return sprintf('zip://%s#%s.%s', $this->path, basename($this->path, '.zip'), $extension);
    }
}
