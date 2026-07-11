<?php

namespace App\Controllers;

use App\Models\Category;
use App\Middleware\AuthMiddleware;

class CategoryController
{
    private $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new Category();
    }

    // GET /api/categories (public)
    public function index()
    {
        $categories = $this->categoryModel->all();
        echo json_encode(['status' => 'success', 'data' => $categories]);
    }

    // GET /api/categories/{id} (public)
    public function show($id)
    {
        $category = $this->categoryModel->find($id);
        if (!$category) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Kategori tidak ditemukan']);
            return;
        }
        echo json_encode(['status' => 'success', 'data' => $category]);
    }

    // POST /api/categories (auth)
    public function store()
    {
        AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['name']) || empty($input['name'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Nama kategori wajib diisi']);
            return;
        }
        $input['slug'] = $this->generateSlug($input['name']);
        $success = $this->categoryModel->create($input);
        if (!$success) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan kategori']);
            return;
        }
        echo json_encode(['status' => 'success', 'message' => 'Kategori berhasil ditambahkan']);
    }

    // PUT /api/categories/{id} (auth)
    public function update($id)
    {
        AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['name']) || empty($input['name'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Nama kategori wajib diisi']);
            return;
        }
        $category = $this->categoryModel->find($id);
        if (!$category) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Kategori tidak ditemukan']);
            return;
        }
        $input['slug'] = $this->generateSlug($input['name'], $id);
        $success = $this->categoryModel->update($id, $input);
        if (!$success) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal mengupdate kategori']);
            return;
        }
        echo json_encode(['status' => 'success', 'message' => 'Kategori berhasil diupdate']);
    }

    // DELETE /api/categories/{id} (auth)
    public function destroy($id)
    {
        AuthMiddleware::authenticate();
        $category = $this->categoryModel->find($id);
        if (!$category) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Kategori tidak ditemukan']);
            return;
        }
        $success = $this->categoryModel->delete($id);
        if (!$success) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus kategori']);
            return;
        }
        echo json_encode(['status' => 'success', 'message' => 'Kategori berhasil dihapus']);
    }

    private function generateSlug($name, $excludeId = null)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        $db = \App\Config\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $excludeId ?? 0]);
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            $slug .= '-' . time();
        }
        return $slug;
    }
}