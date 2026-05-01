// src/Controllers/UploadController.php
<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\UploadService;

class UploadController {
    private UploadService $uploadService;

    public function __construct() {
        $this->uploadService = new UploadService();
    }

    public function uploadImage(Request $request): void {
        $file = $_FILES['image'] ?? null;
        $userId = $request->getAttribute('user_id'); 
        
        $url = $this->uploadService->uploadImage($file, $userId);

        Response::json([
            'message' => 'Файл загружен',
            'url' => $url
        ], 201);
    }
}