<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\AdminService;
use App\Core\HttpException;

class AdminController {
    private AdminService $adminService;

    public function __construct() {
        $this->adminService = new AdminService();
    }

    public function getAllUsers(Request $request): void {
        $users = $this->adminService->getAllUsers();
        Response::json([
            'data' => array_map(fn($user) => $user->toArray(), $users)
        ]);
    }

    public function toggleStatus(Request $request, string $id): void {
        $adminId = $request->getAttribute('user_id');
        $this->adminService->toggleUserStatus($adminId, (int)$id);
        Response::json(['message' => 'Статус пользователя изменен']);
    }

    public function changeRole(Request $request, string $id): void {
        $adminId = $request->getAttribute('user_id');
        $data = $request->getJsonBody();
        if (empty($data['role'])) throw new HttpException("Роль не указана", 400);
        
        $this->adminService->changeUserRole($adminId, (int)$id, $data['role']);
        Response::json(['message' => 'Роль пользователя изменена']);
    }

    public function createUser(Request $request): void {
        $this->adminService->createUser($request->getJsonBody());
        Response::json(['message' => 'Пользователь создан, письмо отправлено'], 201);
    }
}