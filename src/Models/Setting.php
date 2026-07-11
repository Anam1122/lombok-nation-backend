<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Setting
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function get($key)
    {
        $stmt = $this->db->prepare("SELECT value FROM settings WHERE key_name = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['value'] : null;
    }

    public function set($key, $value)
    {
        $stmt = $this->db->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?) 
                                    ON DUPLICATE KEY UPDATE value = ?");
        return $stmt->execute([$key, $value, $value]);
    }

    public function getAll()
    {
        $stmt = $this->db->query("SELECT key_name, value FROM settings");
        return $stmt->fetchAll();
    }
}