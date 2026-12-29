<?php

declare(strict_types=1);

namespace App\Tile;

/**
 * Keeps finished tiles as files: <folder>/<data version>/<z>/<x>/<y>.mvt
 * After an import the version changes, so old tiles are never found again.
 */
final readonly class TileCache
{
    public function __construct(private string $folder)
    {
    }

    /** The saved tile, or null if there is none. */
    public function find(int $version, TileCoordinate $tile): ?string
    {
        $path = $this->path($version, $tile);
        $content = is_file($path) ? file_get_contents($path) : false;

        return $content === false ? null : $content;
    }

    /** A tile that cannot be saved is only written to the log: the user still gets it. */
    public function save(int $version, TileCoordinate $tile, string $content): void
    {
        if (!is_dir("$this->folder/$version")) {
            $this->deleteOlderThan($version);
        }

        $path = $this->path($version, $tile);
        $temporaryPath = $path . '.' . bin2hex(random_bytes(4));

        // The @ hides PHP's own warnings, which would otherwise be printed into the binary tile.
        @mkdir(dirname($path), recursive: true);

        // Written under another name and then renamed, so nobody can read half a tile.
        $saved = @file_put_contents($temporaryPath, $content) === strlen($content)
            && @rename($temporaryPath, $path);

        if (!$saved) {
            @unlink($temporaryPath);
            error_log("Tile was not saved: $path");
        }
    }

    private function path(int $version, TileCoordinate $tile): string
    {
        return "$this->folder/$version/$tile->z/$tile->x/$tile->y.mvt";
    }

    private function deleteOlderThan(int $version): void
    {
        foreach (glob("$this->folder/*") ?: [] as $oldFolder) {
            if ((int) basename($oldFolder) >= $version) {
                continue;
            }

            // A folder must be empty before it can be deleted: files first, then x, z and the version.
            foreach (['/*/*/*', '/*/*', '/*', ''] as $level) {
                foreach (glob($oldFolder . $level) ?: [] as $path) {
                    is_dir($path) ? @rmdir($path) : @unlink($path);
                }
            }
        }
    }
}
