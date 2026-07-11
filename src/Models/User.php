<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class User
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function findByUsername($username)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function updateToken($userId, $token)
    {
        // Tambahkan kolom api_token dulu di tabel users
        $stmt = $this->db->prepare("UPDATE users SET api_token = ? WHERE id = ?");
        return $stmt->execute([$token, $userId]);
    }

    public function findByToken($token)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE api_token = ?");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }
}