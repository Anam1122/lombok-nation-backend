<?php

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Header JSON untuk semua response
header('Content-Type: application/json');

// Matikan error output biar tidak merusak JSON (tapi tetap tampilkan di log)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Load autoloader Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Import semua controller
use App\Controllers\AuthController;
use App\Controllers\ProductController;
use App\Controllers\CategoryController;
use App\Controllers\SettingController;

// Ambil path URI dan method
$request_uri = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

// Hapus query string (jika ada)
if (strpos($request_uri, '?') !== false) {
    $request_uri = substr($request_uri, 0, strpos($request_uri, '?'));
}

// ------------------- ROUTING -------------------

// Health check
if ($request_uri === '/api/health' && $method === 'GET') {
    echo json_encode([
        'status' => 'success',
        'message' => 'API Lombok Nation berjalan dengan baik!',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// Auth
if ($request_uri === '/api/login' && $method === 'POST') {
    $controller = new AuthController();
    $controller->login();
    exit;
}

// ---------- Produk ----------
// GET /api/products (public)
if ($request_uri === '/api/products' && $method === 'GET') {
    $controller = new ProductController();
    $controller->index();
    exit;
}

// POST /api/products (auth)
if ($request_uri === '/api/products' && $method === 'POST') {
    $controller = new ProductController();
    $controller->store();
    exit;
}

// GET /api/products/{id} (public)
if (preg_match('#^/api/products/(\d+)$#', $request_uri, $matches) && $method === 'GET') {
    $controller = new ProductController();
    $controller->show($matches[1]);
    exit;
}

// PUT /api/products/{id} (auth)
if (preg_match('#^/api/products/(\d+)$#', $request_uri, $matches) && $method === 'PUT') {
    $controller = new ProductController();
    $controller->update($matches[1]);
    exit;
}

// DELETE /api/products/{id} (auth)
if (preg_match('#^/api/products/(\d+)$#', $request_uri, $matches) && $method === 'DELETE') {
    $controller = new ProductController();
    $controller->destroy($matches[1]);
    exit;
}

// Upload gambar
if (preg_match('#^/api/products/(\d+)/images$#', $request_uri, $matches) && $method === 'POST') {
    $controller = new ProductController();
    $controller->uploadImages($matches[1]);
    exit;
}

// Set thumbnail
if (preg_match('#^/api/products/(\d+)/thumbnail$#', $request_uri, $matches) && $method === 'PUT') {
    $controller = new ProductController();
    $controller->setThumbnail($matches[1]);
    exit;
}

// DELETE /api/products/{id}/images/{imageId}
if (preg_match('#^/api/products/(\d+)/images/(\d+)$#', $request_uri, $matches) && $method === 'DELETE') {
    $controller = new ProductController();
    $controller->deleteImage($matches[1], $matches[2]);
    exit;
}

// ---------- Kategori ----------
// GET /api/categories (public)
if ($request_uri === '/api/categories' && $method === 'GET') {
    $controller = new CategoryController();
    $controller->index();
    exit;
}

// GET /api/categories/{id} (public)
if (preg_match('#^/api/categories/(\d+)$#', $request_uri, $matches) && $method === 'GET') {
    $controller = new CategoryController();
    $controller->show($matches[1]);
    exit;
}

// POST /api/categories (auth)
if ($request_uri === '/api/categories' && $method === 'POST') {
    $controller = new CategoryController();
    $controller->store();
    exit;
}

// PUT /api/categories/{id} (auth)
if (preg_match('#^/api/categories/(\d+)$#', $request_uri, $matches) && $method === 'PUT') {
    $controller = new CategoryController();
    $controller->update($matches[1]);
    exit;
}

// DELETE /api/categories/{id} (auth)
if (preg_match('#^/api/categories/(\d+)$#', $request_uri, $matches) && $method === 'DELETE') {
    $controller = new CategoryController();
    $controller->destroy($matches[1]);
    exit;
}

// ---------- Settings ----------
// GET /api/settings (public)
if ($request_uri === '/api/settings' && $method === 'GET') {
    $controller = new SettingController();
    $controller->index();
    exit;
}

// GET /api/settings/{key} (public)
if (preg_match('#^/api/settings/([a-zA-Z0-9_]+)$#', $request_uri, $matches) && $method === 'GET') {
    $controller = new SettingController();
    $controller->show($matches[1]);
    exit;
}

// PUT /api/settings (auth)
if ($request_uri === '/api/settings' && $method === 'PUT') {
    $controller = new SettingController();
    $controller->update();
    exit;
}

// ---------- 404 ----------
http_response_code(404);
echo json_encode([
    'status' => 'error',
    'message' => 'Endpoint tidak ditemukan'
]);
exit;
