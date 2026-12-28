<?php

declare(strict_types=1);

// The only PHP file the web server runs. Apache sends every URL that is not a real file here.

use App\Http\Request;
use App\Http\Router;

/** @var Router $router */
$router = require __DIR__ . '/../bootstrap.php';

$router->dispatch(Request::fromGlobals())->send();
