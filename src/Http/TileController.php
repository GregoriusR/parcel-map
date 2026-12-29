<?php

declare(strict_types=1);

namespace App\Http;

use App\Repository\TileRepository;
use App\Tile\TileCache;
use App\Tile\TileCoordinate;

/** Answers /tiles/{z}/{x}/{y}.mvt. */
final readonly class TileController
{
    public function __construct(private TileRepository $tiles, private TileCache $cache)
    {
    }

    public function show(string $z, string $x, string $y): Response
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

        return new Response($content, 200, 'application/vnd.mapbox-vector-tile');
    }
}
