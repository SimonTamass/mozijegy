<?php
declare(strict_types=1);

$kernel = require __DIR__ . '/../bootstrap/app.php';
$request = App\Core\Request::fromGlobals();
$response = $kernel->handle($request);
$response->send();

