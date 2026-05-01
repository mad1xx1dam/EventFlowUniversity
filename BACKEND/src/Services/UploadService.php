<?php
namespace App\Services;

use App\Core\HttpException;
use App\Core\Config;

class UploadService {
    private string $uploadDir;
    private string $uploadUrl;
    private int $maxImageSizeMb = 10;

    public function __construct() {
        $this->uploadDir = Config::get('upload_dir') ?? __DIR__ . '/../../public/uploads/';
        $this->uploadUrl = Config::get('upload_url') ?? '/uploads/';
    }

    public function uploadImage(?array $file, int $userId): string {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            throw new HttpException("Файл не был загружен", 400);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'])) {
            throw new HttpException("Разрешены только форматы JPG, PNG и WEBP", 400);
        }

        if ($file['size'] > $this->maxImageSizeMb * 1024 * 1024) {
            throw new HttpException("Размер файла не должен превышать {$this->maxImageSizeMb} МБ", 400);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        // привязываем файл к пользователю через префикс
        $filename = 'user_' . $userId . '_' . uniqid('poster_') . '.' . $extension;
        
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }

        $destination = rtrim($this->uploadDir, '/') . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new HttpException("Ошибка при сохранении файла", 500);
        }

        return rtrim($this->uploadUrl, '/') . '/' . $filename;
    }
}