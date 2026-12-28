<?php

declare(strict_types=1);

namespace App\Http;

use App\Repository\ParcelRepository;

/** Answers /api/parcels/{id}. */
final readonly class ParcelController
{
    public function __construct(private ParcelRepository $parcels)
    {
    }

    public function show(string $id): Response
    {
        // The id comes from the URL, so it can be any text. 18 digits always fit into a PHP integer.
        if (preg_match('/^\d{1,18}$/D', $id) !== 1) {
            return Response::json(['error' => 'A parcel id is a number'], 400);
        }

        $parcel = $this->parcels->findDetails((int) $id);

        if ($parcel === null) {
            return Response::json(['error' => 'Parcel not found'], 404);
        }

        return Response::json($parcel);
    }
}
