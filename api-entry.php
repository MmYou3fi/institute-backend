<?php

declare(strict_types=1);

define('BASE_PATH', __DIR__);
define('PUBLIC_PATH', BASE_PATH . '/public');

require BASE_PATH . '/app/bootstrap.php';

use Core\Cors;
use Core\Env;
use Core\Router;

Env::load(BASE_PATH . '/.env');
Cors::handle();

require_once BASE_PATH . '/routes/api.php';

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

Router::dispatch($uri, $method);
