<?php

declare(strict_types=1);

// Creates every object of the application and connects them. Nothing is created elsewhere.
// public/index.php uses the router, bin/import.php uses the import classes.

use App\Http\Router;
use App\Http\StatusController;
use App\Import\CuzkClient;
use App\Import\GmlReader;

require __DIR__ . '/vendor/autoload.php';

$database = new PDO(
    sprintf('pgsql:host=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_NAME')),
    (string) getenv('DB_USER'),
    (string) getenv('DB_PASSWORD'),
);

$client = new CuzkClient('https://services.cuzk.cz/gml/inspire/cpx/epsg-4258', __DIR__ . '/var/cuzk');

$statusController = new StatusController($database);

$router = new Router();
$router->get('/', fn () => $statusController->show());

return ['router' => $router, 'client' => $client, 'reader' => new GmlReader()];
