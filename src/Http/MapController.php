<?php

declare(strict_types=1);

namespace App\Http;

use App\Repository\CadastralUnitRepository;
use App\Repository\TileRepository;

/** Answers / with the page, and /api/cadastral-units with what the page needs to start. */
final readonly class MapController
{
    public function __construct(
        private string $pageFile,
        private CadastralUnitRepository $units,
        private TileRepository $tiles,
    ) {
    }

    public function show(): Response
    {
        return new Response((string) file_get_contents($this->pageFile));
    }

    public function units(): Response
    {
        return Response::json([
            // Text, because it is only copied into the tile URL and never calculated with.
            'version' => (string) $this->tiles->dataVersion(),
            'units' => $this->units->findImported(),
        ]);
    }
}
