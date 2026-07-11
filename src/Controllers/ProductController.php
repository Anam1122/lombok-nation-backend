<?php

namespace App\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Middleware\AuthMiddleware;

class ProductController
{
    private $productModel;

    public function __construct()
    {
        $this->productModel = new Product();
    }

    // GET /api/products (public)
    public function index()
    {
        $filters = $_GET; // category_id, search, is_new, is_best_seller
        $products = $this->productModel->all($filters);
        echo json_encode(['status' => 'success', 'data' => $products]);
    }

    // GET /api/products/{id} (public)
    public function show($id)
    {
        $product = $this->productModel->find($id);
        if (!$product) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan']);
            return;
        }
        echo json_encode(['status' => 'success', 'data' => $product]);
    }

    // POST /api/products (auth required)
    public function store()
    {
        AuthMiddleware::authenticate();

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$this->validateProduct($input)) {
            return;
        }

        $input['slug'] = $this->generateSlug($input['name']);

        $productId = $this->productModel->create($input);
        if (!$productId) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan produk']);
            return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Produk berhasil ditambahkan', 'data' => ['id' => $productId]]);
    }

    // PUT /api/products/{id} (auth required)
    public function update($id)
    {
        AuthMiddleware::authenticate();

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$this->validateProduct($input, false)) {
            return;
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan']);
            return;
        }

        $input['slug'] = $this->generateSlug($input['name'], $id);
        $success = $this->productModel->update($id, $input);
        if (!$success) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal mengupdate produk']);
            return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Produk berhasil diupdate']);
    }

    // DELETE /api/products/{id} (auth required)
    public function destroy($id)
    {
        AuthMiddleware::authenticate();

        $product = $this->productModel->find($id);
        if (!$product) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan']);
            return;
        }

        // Hapus gambar fisik
        $this->deleteProductImages($id);

        $success = $this->productModel->delete($id);
        if (!$success) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus produk']);
            return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Produk berhasil dihapus']);
    }

    // POST /api/products/{id}/images (auth required)
    public function uploadImages($id)
    {
        AuthMiddleware::authenticate();

        $product = $this->productModel->find($id);
        if (!$product) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan']);
            return;
        }

        if (empty($_FILES['images'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada file yang diupload']);
            return;
        }

        $uploadDir = __DIR__ . '/../../public/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uploaded = [];
        $files = $_FILES['images'];
        $fileCount = is_array($files['name']) ? count($files['name']) : 1;

        for ($i = 0; $i < $fileCount; $i++) {
            $error = is_array($files['error']) ? $files['error'][$i] : $files['error'];
            if ($error !== UPLOAD_ERR_OK) {
                continue;
            }

            $tmpName = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
            $origName = basename(is_array($files['name']) ? $files['name'][$i] : $files['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $allowed)) {
                continue;
            }

            $newName = uniqid('prod_') . '.' . $ext;
            $dest = $uploadDir . $newName;

            if (move_uploaded_file($tmpName, $dest)) {
                $imageUrl = '/uploads/' . $newName;
                $thumbnail = $this->productModel->getThumbnail($id);
                $isThumbnail = ($thumbnail === null);
                $imageId = $this->productModel->addImage($id, $imageUrl, $isThumbnail);
                $uploaded[] = [
                    'id' => $imageId,
                    'url' => $imageUrl,
                    'thumbnail' => $isThumbnail
                ];
            }
        }

        if (empty($uploaded)) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal upload file atau format tidak didukung']);
            return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Gambar berhasil diupload', 'data' => $uploaded]);
    }

    // PUT /api/products/{id}/thumbnail (auth required)
    public function setThumbnail($id)
    {
        AuthMiddleware::authenticate();

        $input = json_decode(file_get_contents('php://input'), true);
        if (!isset($input['image_id'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'image_id wajib diisi']);
            return;
        }

        $product = $this->productModel->find($id);
        if (!$product) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan']);
            return;
        }

        $imageId = $input['image_id'];
        $images = $this->productModel->getImages($id);
        $found = false;
        foreach ($images as $img) {
            if ($img['id'] == $imageId) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Gambar tidak ditemukan untuk produk ini']);
            return;
        }

        $this->productModel->setThumbnail($id, $imageId);
        echo json_encode(['status' => 'success', 'message' => 'Thumbnail berhasil diupdate']);
    }

    // DELETE /api/products/{id}/images/{imageId} (auth required)
    public function deleteImage($productId, $imageId)
    {
        AuthMiddleware::authenticate();

        $product = $this->productModel->find($productId);
        if (!$product) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Produk tidak ditemukan']);
            return;
        }

        $images = $this->productModel->getImages($productId);
        $found = false;
        $imageUrl = null;
        foreach ($images as $img) {
            if ($img['id'] == $imageId) {
                $found = true;
                $imageUrl = $img['image_url'];
                break;
            }
        }
        if (!$found) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Gambar tidak ditemukan untuk produk ini']);
            return;
        }

        // Hapus file fisik
        $fullPath = __DIR__ . '/../../public' . $imageUrl; // ex: /../../public/uploads/prod_xxx.jpg
        if (file_exists($fullPath) && is_file($fullPath)) {
            unlink($fullPath);
        }

        $success = $this->productModel->deleteImage($imageId);
        if (!$success) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Gagal menghapus gambar dari database']);
            return;
        }

        // Jika gambar yang dihapus adalah thumbnail, set thumbnail baru
        $wasThumbnail = false;
        foreach ($images as $img) {
            if ($img['id'] == $imageId && $img['is_thumbnail'] == 1) {
                $wasThumbnail = true;
                break;
            }
        }
        if ($wasThumbnail) {
            $remaining = $this->productModel->getImages($productId);
            if (!empty($remaining)) {
                $newThumbId = $remaining[0]['id'];
                $this->productModel->setThumbnail($productId, $newThumbId);
            }
        }

        echo json_encode(['status' => 'success', 'message' => 'Gambar berhasil dihapus']);
    }

    // --- Helper functions ---

    private function validateProduct($input, $requireAll = true)
    {
        $required = ['category_id', 'name', 'price'];
        foreach ($required as $field) {
            if (!isset($input[$field]) || empty($input[$field])) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => "Field '$field' wajib diisi"]);
                return false;
            }
        }
        return true;
    }

    private function generateSlug($name, $excludeId = null)
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
        $db = \App\Config\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $excludeId ?? 0]);
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            $slug .= '-' . uniqid();
        }
        return $slug;
    }

    private function deleteProductImages($productId)
    {
        $images = $this->productModel->getImages($productId);
        foreach ($images as $img) {
            $fullPath = __DIR__ . '/../../public' . $img['image_url']; // ex: .../public/uploads/prod_xxx.jpg
            if (file_exists($fullPath) && is_file($fullPath)) {
                unlink($fullPath);
            }
        }
        // Hapus semua record gambar dari database
        $this->productModel->deleteImages($productId);
    }
}