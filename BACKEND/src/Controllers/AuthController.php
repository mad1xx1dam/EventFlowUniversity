<?php
namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\HttpException;
use App\Services\AuthService;

class AuthController {
    private AuthService $authService;

    public function __construct() {
        $this->authService = new AuthService();
    }

    public function register(Request $request): void {
        $data = $request->getJsonBody();
        $user = $this->authService->register($data);
        
        Response::json([
            'message' => 'Регистрация успешна',
            'user_id' => $user->id
        ], 201);
    }

    public function login(Request $request): void {
        $data = $request->getJsonBody();
        $result = $this->authService->login($data['email'] ?? '', $data['password'] ?? '');
        
        Response::json([
            'message' => 'Успешный вход',
            'data' => $result
        ]);
    }

    public function verify(Request $request): void {
        $data = $request->getJsonBody();
        
        if (empty($data['token'])) {
            throw new HttpException("Токен обязателен", 400);
        }

        $this->authService->verifyEmail($data['token']);
        
        Response::json([
            'message' => 'Email успешно подтвержден'
        ]);
    }
}