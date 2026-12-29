<?php

declare(strict_types=1);

// Creates every object of the application and connects them. Nothing is created elsewhere.
// public/index.php uses the router, the commands in bin/ use the importers and the units.

use App\Http\MapController;
use App\Http\ParcelController;
use App\Http\Router;
use App\Http\TileController;
use App\Import\CuzkClient;
use App\Import\GmlReader;
use App\Import\ParcelImporter;
use App\Import\UnitListImporter;
use App\Import\UnitListReader;
use App\Repository\CadastralUnitRepository;
use App\Repository\ParcelRepository;
use App\Repository\TileRepository;
use App\Repository\UnitListRepository;
use App\Tile\TileCache;

require __DIR__ . '/vendor/autoload.php';

$database = new PDO(
    sprintf('pgsql:host=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_NAME')),
    (string) getenv('DB_USER'),
    (string) getenv('DB_PASSWORD'),
);

$units = new CadastralUnitRepository($database);

$importer = new ParcelImporter(
    $database,
    new CuzkClient('https://services.cuzk.cz/gml/inspire/cpx/epsg-4258', __DIR__ . '/var/cuzk'),
    new GmlReader(),
    $units,
    new ParcelRepository($database),
);

$unitListImporter = new UnitListImporter(
    $database,
    new CuzkClient('https://services.cuzk.cz/sestavy/cis', __DIR__ . '/var/cuzk'),
    new UnitListReader(),
    new UnitListRepository($database),
);

$tileRepository = new TileRepository($database);
$mapController = new MapController(
    __DIR__ . '/templates/map.html',
    $units,
    $tileRepository,
);
$parcelController = new ParcelController(new ParcelRepository($database));
$tileController = new TileController($tileRepository, new TileCache(__DIR__ . '/var/tiles'));

$router = new Router();
$router->get('/', fn () => $mapController->show());
$router->get('/api/cadastral-units', fn () => $mapController->units());
$router->get('/api/parcels/{id}', fn ($request, $parameters) => $parcelController->show($parameters['id']));
$router->get(
    '/tiles/{z}/{x}/{y}.mvt',
    fn ($request, $parameters) => $tileController->show(
        $parameters['z'],
        $parameters['x'],
        $parameters['y'],
        $request->query['v'] ?? null,
    ),
);

return [
    'router' => $router,
    'importer' => $importer,
    'unitListImporter' => $unitListImporter,
    'units' => $units,
];
