<?php

declare(strict_types=1);

// Creates every object of the application and connects them. Nothing is created elsewhere.

use App\Http\Router;
use App\Http\StatusController;

require __DIR__ . '/vendor/autoload.php';

$database = new PDO(
    sprintf('pgsql:host=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_NAME')),
    (string) getenv('DB_USER'),
    (string) getenv('DB_PASSWORD'),
);

$statusController = new StatusController($database);

$router = new Router();
$router->get('/', fn () => $statusController->show());

return $router;
