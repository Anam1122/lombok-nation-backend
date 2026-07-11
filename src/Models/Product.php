<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Product
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function all($filters = [])
    {
        $sql = "SELECT p.*, c.name as category_name FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE 1=1";
        $params = [];

        if (!empty($filters['category_id'])) {
            $sql .= " AND p.category_id = ?";
            $params[] = $filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND p.name LIKE ?";
            $params[] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['is_new'])) {
            $sql .= " AND p.is_new = 1";
        }

        if (!empty($filters['is_best_seller'])) {
            $sql .= " AND p.is_best_seller = 1";
        }

        $sql .= " ORDER BY p.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ambil gambar untuk setiap produk (thumbnail dan gallery)
        foreach ($products as &$product) {
            $product['images'] = $this->getImages($product['id']);
            $product['thumbnail'] = $this->getThumbnail($product['id']);
        }

        return $products;
    }

    public function find($id)
    {
        $stmt = $this->db->prepare("SELECT p.*, c.name as category_name FROM products p 
                                    LEFT JOIN categories c ON p.category_id = c.id 
                                    WHERE p.id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            $product['images'] = $id ? $this->getImages($id) : [];
            $product['thumbnail'] = $id ? $this->getThumbnail($id) : null;
        }

        return $product;
    }

    public function create($data)
    {
        $stmt = $this->db->prepare("INSERT INTO products 
                                    (category_id, name, slug, price, description, status, is_best_seller, is_new) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $success = $stmt->execute([
            $data['category_id'],
            $data['name'],
            $data['slug'],
            $data['price'],
            $data['description'] ?? '',
            $data['status'] ?? 'active',
            $data['is_best_seller'] ?? 0,
            $data['is_new'] ?? 0
        ]);

        if ($success) {
            return $this->db->lastInsertId();
        }
        return false;
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare("UPDATE products SET 
                                    category_id = ?, name = ?, slug = ?, price = ?, 
                                    description = ?, status = ?, is_best_seller = ?, is_new = ? 
                                    WHERE id = ?");
        return $stmt->execute([
            $data['category_id'],
            $data['name'],
            $data['slug'],
            $data['price'],
            $data['description'] ?? '',
            $data['status'] ?? 'active',
            $data['is_best_seller'] ?? 0,
            $data['is_new'] ?? 0,
            $id
        ]);
    }

    public function delete($id)
    {
        // Hapus juga gambar-gambarnya (bisa di-trigger, kita lakukan manual)
        $this->deleteImages($id);
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // --- Gambar ---
    public function getImages($productId)
    {
        $stmt = $this->db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_thumbnail DESC, id ASC");
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getThumbnail($productId)
    {
        $stmt = $this->db->prepare("SELECT image_url FROM product_images WHERE product_id = ? AND is_thumbnail = 1 LIMIT 1");
        $stmt->execute([$productId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['image_url'] : null;
    }

    // Method addImage yang sudah dipastikan aman dan sesuai intruksi
    public function addImage($productId, $imageUrl, $isThumbnail = false)
    {
        $stmt = $this->db->prepare("INSERT INTO product_images (product_id, image_url, is_thumbnail) VALUES (?, ?, ?)");
        $stmt->execute([$productId, $imageUrl, $isThumbnail ? 1 : 0]);
        return $this->db->lastInsertId();
    }

    public function deleteImages($productId)
    {
        $stmt = $this->db->prepare("DELETE FROM product_images WHERE product_id = ?");
        return $stmt->execute([$productId]);
    }

    // Method baru untuk menghapus satu gambar berdasarkan imageId
    public function deleteImage($imageId)
    {
        $stmt = $this->db->prepare("DELETE FROM product_images WHERE id = ?");
        return $stmt->execute([$imageId]);
    }

    public function setThumbnail($productId, $imageId)
    {
        // Reset semua thumbnail untuk produk ini
        $stmt = $this->db->prepare("UPDATE product_images SET is_thumbnail = 0 WHERE product_id = ?");
        $stmt->execute([$productId]);
        // Set yang dipilih menjadi thumbnail
        $stmt = $this->db->prepare("UPDATE product_images SET is_thumbnail = 1 WHERE id = ? AND product_id = ?");
        return $stmt->execute([$imageId, $productId]);
    }
}
