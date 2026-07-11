<?php

namespace App\Config;

use PDO;
use PDOException;

class Database
{ // <-- Tanda kurung kurawal buka ini wajib ada di sini
    private static $instance = null;
    private $connection;

    private function __construct()
    {
        $host = 'sql211.infinityfree.com';       // Mengganti localhost
        $dbname = 'if0_42387945_lombok_db';     // Mengganti lombok_nation
        $username = 'if0_42387945';             // Mengganti root
        $password = 'Tahubulat516';    // Pastikan ini diisi password akun InfinityFree kamu

        try {
            $this->connection = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->connection;
    }
}
