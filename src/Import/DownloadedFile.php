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

    /** The XML inside the ZIP. PHP reads it through zip:// without unpacking it to the disk. */
    public function xmlSource(): string
    {
        return sprintf('zip://%s#%s.xml', $this->path, basename($this->path, '.zip'));
    }
}
