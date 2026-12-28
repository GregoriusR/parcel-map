<?php

declare(strict_types=1);

// Creates every object of the application and connects them. Nothing is created elsewhere.
// public/index.php uses the router, the commands in bin/ use the two importers.

use App\Http\ParcelController;
use App\Http\Router;
use App\Http\StatusController;
use App\Import\CuzkClient;
use App\Import\GmlReader;
use App\Import\ParcelImporter;
use App\Import\UnitListImporter;
use App\Import\UnitListReader;
use App\Repository\CadastralUnitRepository;
use App\Repository\ParcelRepository;
use App\Repository\UnitListRepository;

require __DIR__ . '/vendor/autoload.php';

$database = new PDO(
    sprintf('pgsql:host=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_NAME')),
    (string) getenv('DB_USER'),
    (string) getenv('DB_PASSWORD'),
);

$importer = new ParcelImporter(
    $database,
    new CuzkClient('https://services.cuzk.cz/gml/inspire/cpx/epsg-4258', __DIR__ . '/var/cuzk'),
    new GmlReader(),
    new CadastralUnitRepository($database),
    new ParcelRepository($database),
);

$unitListImporter = new UnitListImporter(
    $database,
    new CuzkClient('https://services.cuzk.cz/sestavy/cis', __DIR__ . '/var/cuzk'),
    new UnitListReader(),
    new UnitListRepository($database),
);

$statusController = new StatusController($database);
$parcelController = new ParcelController(new ParcelRepository($database));

$router = new Router();
$router->get('/', fn () => $statusController->show());
$router->get('/api/parcels/{id}', fn ($request, $parameters) => $parcelController->show($parameters['id']));

return ['router' => $router, 'importer' => $importer, 'unitListImporter' => $unitListImporter];
