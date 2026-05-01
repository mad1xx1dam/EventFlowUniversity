<?php
namespace App\Middleware;

use App\Core\Request;
use App\Core\HttpException;

class RoleMiddleware {
    public function handle(Request $request, array $allowedRoles = []): void {
        $userRole = $request->getAttribute('user_role');

        if (!$userRole) {
            throw new HttpException("Пользователь не авторизован", 401);
        }

        if (!in_array($userRole, $allowedRoles)) {
            throw new HttpException("Недостаточно прав для выполнения операции", 403);
        }
    }
}