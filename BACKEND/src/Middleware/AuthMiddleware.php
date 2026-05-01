<?php
namespace App\Middleware;

use App\Core\Request;
use App\Core\HttpException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;
use App\Core\Config;
use App\Repositories\UserRepository; 

class AuthMiddleware {
    public function handle(Request $request): void {
        $authHeader = $request->getHeader('Authorization');
        
        if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            throw new HttpException("Отсутствует токен авторизации", 401);
        }

        $token = $matches[1];
        $jwtConfig = Config::get('jwt'); 
        
        try {
            $decoded = JWT::decode($token, new Key($jwtConfig['secret'], 'HS256'));
            
            // проверяем актуальный статус пользователя в базе данных
            $userRepo = new UserRepository();
            $user = $userRepo->findById((int)$decoded->sub);
            
            if (!$user) {
                throw new HttpException("Пользователь не найден", 401);
            }
            if (!$user->enabled) {
                throw new HttpException("Ваш аккаунт заблокирован администратором", 403);
            }
            
            $request->setAttribute('user_id', $decoded->sub);
            $request->setAttribute('user_role', $decoded->role);
            $request->setAttribute('user_email', $decoded->email ?? '');
                        
        } catch (Throwable $e) {
            throw new HttpException("Недействительный или просроченный токен: " . $e->getMessage(), 401);
        }
    }
}