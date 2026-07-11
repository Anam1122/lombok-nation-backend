<?php

namespace App\Middleware;

use App\Models\User;

class AuthMiddleware
{
    public static function authenticate()
    {
        // Ambil header Authorization
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (empty($authHeader)) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Token tidak ditemukan']);
            exit;
        }

        // Format: Bearer {token}
        if (strpos($authHeader, 'Bearer ') !== 0) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Format token salah. Gunakan Bearer token']);
            exit;
        }

        $token = substr($authHeader, 7); // Hilangkan 'Bearer '

        // Cek token di database
        $userModel = new User();
        $user = $userModel->findByToken($token);

        if (!$user) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Token tidak valid atau sudah kadaluwarsa']);
            exit;
        }

        // Simpan user yang sedang login untuk digunakan di controller
        return $user;
    }
}