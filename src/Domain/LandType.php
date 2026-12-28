<?php

declare(strict_types=1);

namespace App\Domain;

/** Druh pozemku. The list is fixed by decree 357/2013 Sb., the code words are ČÚZK's. */
enum LandType: string
{
    case ArableGround = 'ArableGround'; // orná půda
    case Hopgarden = 'Hopgarden'; // chmelnice
    case Vineyard = 'Vineyard'; // vinice
    case Garden = 'Garden'; // zahrada
    case Orchard = 'Orchard'; // ovocný sad
    case Grassland = 'Grassland'; // trvalý travní porost
    case Forest = 'Forest'; // lesní pozemek
    case WaterArea = 'WaterArea'; // vodní plocha
    case BuiltUpArea = 'BuiltUpArea'; // zastavěná plocha a nádvoří
    case OtherArea = 'OtherArea'; // ostatní plocha
}
