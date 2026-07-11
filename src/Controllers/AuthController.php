<?php

namespace App\Controllers;

use App\Models\User;

class AuthController
{
    public function login()
    {
        // Ambil data JSON dari request body
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['username']) || !isset($input['password'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Username dan password wajib diisi']);
            return;
        }

        $username = $input['username'];
        $password = $input['password'];

        $userModel = new User();
        $user = $userModel->findByUsername($username);

        if (!$user) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Username tidak ditemukan']);
            return;
        }

        // Verifikasi password (bcrypt)
        if (!password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Password salah']);
            return;
        }

        // Generate token acak
        $token = bin2hex(random_bytes(32));

        // Simpan token ke database
        $userModel->updateToken($user['id'], $token);

        echo json_encode([
            'status' => 'success',
            'message' => 'Login berhasil',
            'data' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'api_token' => $token
            ]
        ]);
    }
}