<?php

declare(strict_types=1);

// Creates every object of the application and connects them. Nothing is created elsewhere.
// public/index.php uses the router, bin/import.php uses the importer.

use App\Http\Router;
use App\Http\StatusController;
use App\Import\CuzkClient;
use App\Import\GmlReader;
use App\Import\ParcelImporter;
use App\Repository\CadastralUnitRepository;
use App\Repository\ParcelRepository;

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

$statusController = new StatusController($database);

$router = new Router();
$router->get('/', fn () => $statusController->show());

return ['router' => $router, 'importer' => $importer];
