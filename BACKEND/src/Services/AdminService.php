<?php
namespace App\Services;

use App\Core\HttpException;
use App\Models\User;
use App\Models\UserRole;
use App\Repositories\UserRepository;

class AdminService {
    private UserRepository $userRepository;
    private VerificationTokenRepository $verificationTokenRepository;
    private EmailService $emailService;

    public function __construct() {
        $this->userRepository = new UserRepository();
        $this->verificationTokenRepository = new VerificationTokenRepository();
        $this->emailService = new EmailService();
    }

    public function getAllUsers(): array {
        return $this->userRepository->getAll();
    }

    public function toggleUserStatus(int $adminId, int $targetUserId): void {
        if ($adminId === $targetUserId) {
            throw new HttpException("Нельзя заблокировать самого себя", 400);
        }
        $target = $this->userRepository->findById($targetUserId);
        if (!$target) throw new HttpException("Пользователь не найден", 404);

        $this->userRepository->updateEnabled($targetUserId, !$target->enabled);
    }

    public function changeUserRole(int $adminId, int $targetUserId, string $newRole): void {
        if ($adminId === $targetUserId) {
            throw new HttpException("Нельзя изменить роль самому себе", 400);
        }
        $target = $this->userRepository->findById($targetUserId);
        if (!$target) throw new HttpException("Пользователь не найден", 404);
        
        if ($target->role->value === 'ADMIN') {
            throw new HttpException("Нельзя изменить роль у другого администратора", 403);
        }

        $this->userRepository->updateRole($targetUserId, $newRole);
    }

    public function createUser(array $data): void {
        // Логика аналогична регистрации, но с выбором роли
        if (empty($data['email']) || empty($data['password'])) {
            throw new HttpException("Email и пароль обязательны", 400);
        }
        if ($this->userRepository->findByEmail($data['email'])) {
            throw new HttpException("Email уже занят", 409);
        }

        $user = new User();
        $user->name = $data['name'] ?? 'Guest';
        $user->email = $data['email'];
        $user->password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $user->role = \App\Models\UserRole::from($data['role'] ?? 'USER');
        $user->email_verified = false;
        $user->enabled = true;

        $created = $this->userRepository->create($user);

        // Отправка подтверждения
        $token = bin2hex(random_bytes(16));
        $expiresAt = (new \DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');
        $this->tokenRepository->create($created->id, $token, $expiresAt);
        $this->emailService->sendVerificationEmail($created->email, $created->name, $token);
    }
}