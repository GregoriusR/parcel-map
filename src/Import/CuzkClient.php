<?php

declare(strict_types=1);

namespace App\Import;

use DateTimeImmutable;
use RuntimeException;

/** Downloads ZIP files from one folder of the ČÚZK server. */
final readonly class CuzkClient
{
    public function __construct(private string $baseUrl, private string $directory)
    {
    }

    /**
     * Returns null if the file on the server is still the version we already know.
     *
     * @param string $name file name without .zip, for example "776530"
     * @param ?string $knownEtag version mark from the last import, null to download in any case
     */
    public function download(string $name, ?string $knownEtag = null): ?DownloadedFile
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, recursive: true)) {
            throw new RuntimeException("Cannot create the folder {$this->directory}");
        }

        $path = "{$this->directory}/$name.zip";
        // An interrupted download must not look like a complete file, so it gets its final name last.
        $temporaryPath = "$path.part";

        $file = fopen($temporaryPath, 'wb');
        if ($file === false) {
            throw new RuntimeException("Cannot write to $temporaryPath");
        }

        $etag = null;
        $request = curl_init("{$this->baseUrl}/$name.zip");
        curl_setopt_array($request, [
            CURLOPT_FILE => $file,
            CURLOPT_FAILONERROR => true, // 404 or 500 counts as a failure
            CURLOPT_FILETIME => true, // remember the Last-Modified header
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_LOW_SPEED_LIMIT => 1, // give up after 30 seconds without a single byte
            CURLOPT_LOW_SPEED_TIME => 30,
            CURLOPT_HTTPHEADER => $knownEtag === null ? [] : ["If-None-Match: $knownEtag"],
            CURLOPT_HEADERFUNCTION => function ($request, string $header) use (&$etag): int {
                if (stripos($header, 'ETag:') === 0) {
                    $etag = trim(substr($header, strlen('ETag:')));
                }

                return strlen($header); // curl requires the number of bytes we handled
            },
        ]);
        $succeeded = curl_exec($request);
        fclose($file);

        if ($succeeded === false) {
            unlink($temporaryPath);
            throw new RuntimeException('Download failed: ' . curl_error($request));
        }

        if (curl_getinfo($request, CURLINFO_RESPONSE_CODE) === 304) { // 304 Not Modified
            unlink($temporaryPath);

            return null;
        }

        if (!rename($temporaryPath, $path)) {
            throw new RuntimeException("Cannot write to $path");
        }

        $modifiedAt = curl_getinfo($request, CURLINFO_FILETIME); // -1 if the server did not say

        return new DownloadedFile($path, $etag, $modifiedAt < 0 ? null : new DateTimeImmutable("@$modifiedAt"));
    }
}
