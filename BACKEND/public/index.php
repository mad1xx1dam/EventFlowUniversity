<?php
// public/index.php

// подключаем автозагрузчик composer
require_once __DIR__ . '/../vendor/autoload.php';

// НАСТРОЙКА CORS 
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

// включаем отображение ошибок для удобства разработки
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use App\Core\Request;
use App\Core\Router;
use App\Core\Response;
use App\Middleware\AuthMiddleware;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\EventController;
use App\Controllers\GuestController;
use App\Controllers\UploadController;
use App\Controllers\PollController;
use App\Middleware\RoleMiddleware;

// инициализация ядра
$request = new Request();
$router = new Router();

// действия только для админа
$router->add('GET', '/api/admin/users', [AdminController::class, 'getAllUsers'], [AuthMiddleware::class, [RoleMiddleware::class, ['ADMIN']]]);
$router->add('PUT', '/api/admin/users/{id}/status', [AdminController::class, 'toggleStatus'], [AuthMiddleware::class, [RoleMiddleware::class, ['ADMIN']]]);
$router->add('PUT', '/api/admin/users/{id}/role', [AdminController::class, 'changeRole'], [AuthMiddleware::class, [RoleMiddleware::class, ['ADMIN']]]);
$router->add('POST', '/api/admin/users', [AdminController::class, 'createUser'], [AuthMiddleware::class, [RoleMiddleware::class, ['ADMIN']]]);

// аутентификация, регистрация 
$router->add('POST', '/api/auth/login', [AuthController::class, 'login']);
$router->add('POST', '/api/auth/register', [AuthController::class, 'register']);
$router->add('POST', '/api/auth/verify', [AuthController::class, 'verify']);

// мероприятия
$router->add('GET', '/api/events/{id}', [EventController::class, 'getOne'], [AuthMiddleware::class]);
$router->add('POST', '/api/events', [EventController::class, 'create'], [AuthMiddleware::class]);
$router->add('PUT', '/api/events/{id}', [EventController::class, 'update'], [AuthMiddleware::class]);
$router->add('DELETE', '/api/events/{id}', [EventController::class, 'delete'], [AuthMiddleware::class]);
$router->add('GET', '/api/events/{id}/guests/stats', [GuestController::class, 'getCreatorStats'], [AuthMiddleware::class]);
$router->add('GET', '/api/events/my', [EventController::class, 'getMyEvents'], [AuthMiddleware::class]);
$router->add('GET', '/api/events/stats', [EventController::class, 'getStats'], [AuthMiddleware::class]);

// приглашения
$router->add('POST', '/api/events/{id}/guests', [GuestController::class, 'invite'], [AuthMiddleware::class]);
$router->add('GET', '/api/guests/link/{token}', [GuestController::class, 'getGuestInfo']);
$router->add('POST', '/api/guests/link/{token}/rsvp', [GuestController::class, 'respondRsvp']);
$router->add('GET', '/api/guests/link/{token}/stats', [GuestController::class, 'getPublicStats']);

// голосования
$router->add('POST', '/api/events/{id}/polls', [PollController::class, 'create'], [AuthMiddleware::class]);
$router->add('GET', '/api/events/{id}/polls', [PollController::class, 'getPolls'], [AuthMiddleware::class]);
$router->add('POST', '/api/polls/{id}/vote', [PollController::class, 'vote'], [AuthMiddleware::class]);
$router->add('GET', '/api/polls/{id}/stats', [PollController::class, 'getStats']); 

// загрузки
$router->add('POST', '/api/upload', [UploadController::class, 'uploadImage'], [AuthMiddleware::class]);

// глобальный перехват ошибок, чтобы API всегда отвечало JSON форматом
use App\Core\HttpException;
use Throwable;

try {
    $router->dispatch($request);
} catch (HttpException $e) {
    // контролируемая бизнес-ошибка (неверный пароль, занятый email и т.д.)
    Response::error($e->getMessage(), $e->getStatusCode());
} catch (Throwable $e) {
    // непредвиденный сбой
    Response::error("Внутренняя ошибка сервера: " . $e->getMessage(), 500);
}