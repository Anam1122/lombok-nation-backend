<?php

namespace App\Controllers;

use App\Models\Setting;
use App\Middleware\AuthMiddleware;

class SettingController
{
    private $settingModel;

    public function __construct()
    {
        $this->settingModel = new Setting();
    }

    public function index()
    {
        $settings = $this->settingModel->getAll();
        echo json_encode(['status' => 'success', 'data' => $settings]);
    }

    public function show($key)
    {
        $value = $this->settingModel->get($key);
        if ($value === null) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Setting tidak ditemukan']);
            return;
        }
        echo json_encode(['status' => 'success', 'data' => [$key => $value]]);
    }

    public function update()
    {
        AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
            return;
        }
        $updated = [];
        foreach ($input as $key => $value) {
            $this->settingModel->set($key, $value);
            $updated[] = $key;
        }
        echo json_encode(['status' => 'success', 'message' => 'Pengaturan berhasil diupdate', 'data' => $updated]);
    }
}