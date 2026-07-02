<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../config/database.php';

use App\OfertaController;

header('Content-Type: application/json; charset=utf-8');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$path = substr($uri, strlen($scriptDir));
$path = trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'];

$controller = new OfertaController();

if ($path === 'api/ofertas' && $method === 'GET') {
    $controller->index();
} elseif ($path === 'api/ofertas' && $method === 'POST') {
    $controller->store();
} elseif ($path === 'api/ofertas/export' && $method === 'GET') {
    $controller->exportExcel();
} elseif (preg_match('#^api/ofertas/(\d+)/documentos$#', $path, $matches) && $method === 'GET') {
    $controller->listarDocumentos((int) $matches[1]);
} elseif (preg_match('#^api/ofertas/(\d+)/documentos$#', $path, $matches) && $method === 'POST') {
    $controller->uploadDocumento((int) $matches[1]);
} elseif (preg_match('#^api/documentos/(\d+)/download$#', $path, $matches) && $method === 'GET') {
    $controller->downloadDocumento((int) $matches[1]);
} elseif (preg_match('#^api/ofertas/(\d+)$#', $path, $matches) && $method === 'GET') {
    $controller->show((int) $matches[1]);
} elseif (preg_match('#^api/ofertas/(\d+)$#', $path, $matches) && $method === 'PUT') {
    $controller->update((int) $matches[1]);
} elseif (preg_match('#^api/ofertas/(\d+)$#', $path, $matches) && $method === 'DELETE') {
    $controller->destroy((int) $matches[1]);
} elseif (preg_match('#^api/ofertas/(\d+)/cancelar$#', $path, $matches) && $method === 'PUT') {
    $controller->cancelar((int) $matches[1]);
} elseif (preg_match('#^api/actividades/segmentos$#', $path, $matches) && $method === 'GET') {
    $controller->segmentos();
} elseif (preg_match('#^api/actividades/familias$#', $path, $matches) && $method === 'GET') {
    $controller->familias();
} elseif (preg_match('#^api/actividades/clases$#', $path, $matches) && $method === 'GET') {
    $controller->clases();
} elseif (preg_match('#^api/actividades/productos$#', $path, $matches) && $method === 'GET') {
    $controller->productos();
} elseif ($path === 'api/actividades' && $method === 'GET') {
    $controller->actividades();
} else {
    http_response_code(404);
    echo json_encode(['message' => 'Not found']);
}
