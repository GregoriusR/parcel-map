<?php

declare(strict_types=1);

namespace App\Http;

use App\Repository\TileRepository;
use App\Tile\TileCache;
use App\Tile\TileCoordinate;

/** Answers /tiles/{z}/{x}/{y}.mvt. */
final readonly class TileController
{
    private const string KEEP_FOR_A_YEAR = 'public, max-age=31536000, immutable';

    public function __construct(private TileRepository $tiles, private TileCache $cache)
    {
    }

    /** @param mixed $requestedVersion the ?v= in the URL, which can be missing or any text */
    public function show(string $z, string $x, string $y, mixed $requestedVersion = null): Response
    {
        $tile = TileCoordinate::fromText($z, $x, $y);

        if ($tile === null) {
            return Response::json(['error' => 'No such tile'], 400);
        }

        $version = $this->tiles->dataVersion();
        $content = $this->cache->find($version, $tile);

        if ($content === null) {
            $content = $this->tiles->build($tile);

            // Empty tiles are quick to build, and the rest of the world is full of them.
            if ($content !== '') {
                $this->cache->save($version, $tile, $content);
            }
        }

        // The browser may keep the tile only under the current version. A page opened before an import
        // still sends the old one, and must not store new data under it.
        $cacheControl = $requestedVersion === (string) $version ? self::KEEP_FOR_A_YEAR : 'no-cache';

        return new Response($content, 200, 'application/vnd.mapbox-vector-tile', $cacheControl);
    }
}
