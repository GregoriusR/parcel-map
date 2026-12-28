<?php

declare(strict_types=1);

// The only PHP file the web server runs. Apache sends every URL that is not a real file here.

use App\Http\Request;
use App\Http\Router;

/** @var array{router: Router} $services */
$services = require __DIR__ . '/../bootstrap.php';

$services['router']->dispatch(Request::fromGlobals())->send();
