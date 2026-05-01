<?php
namespace App\Services;

use App\Models\User;
use App\Models\UserRole;
use App\Repositories\UserRepository;
use App\Repositories\VerificationTokenRepository;
use App\Repositories\GuestRepository;
use App\Core\HttpException;
use DateTimeImmutable;
use Firebase\JWT\JWT;
use App\Core\Config;

class AuthService {
    private UserRepository $userRepository;
    private VerificationTokenRepository $tokenRepository;
    private EmailService $emailService;
    private GuestRepository $guestRepository;

    public function __construct() {
        $this->userRepository = new UserRepository();
        $this->tokenRepository = new VerificationTokenRepository();
        $this->emailService = new EmailService();
        $this->guestRepository = new GuestRepository();
    }

    public function register(array $data): User {
        if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
            throw new HttpException("все поля обязательны", 400);
        }

        if ($this->userRepository->findByEmail($data['email'])) {
            throw new HttpException("email уже занят", 409);
        }

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $user->role = UserRole::USER;
        $user->email_verified = false;
        $user->enabled = true;

        $createdUser = $this->userRepository->create($user);

        $token = bin2hex(random_bytes(16));
        $expiresAt = (new DateTimeImmutable('+24 hours'))->format('Y-m-d H:i:s');
        
        $this->tokenRepository->create($createdUser->id, $token, $expiresAt);
        $this->emailService->sendVerificationEmail($createdUser->email, $createdUser->name, $token);

        return $createdUser;
    }

    public function login(string $email, string $password): array {
        $user = $this->userRepository->findByEmail($email);
        
        if (!$user) {
            throw new HttpException("неверный email или пароль", 401);
        }

        if (!password_verify($password, $user->password_hash)) {
            throw new HttpException("неверный email или пароль", 401);
        }

        if (!$user->enabled) {
            throw new HttpException("ваш аккаунт заблокирован администратором", 403);
        }

        if (!$user->email_verified) {
            throw new HttpException("пожалуйста, подтвердите вашу почту. ссылка отправлена на " . $user->email, 403);
        }

        $jwtConfig = Config::get('jwt');
        $secretKey = $jwtConfig['secret'];
        $issuedAt = time();
        $expirationTime = $issuedAt + $jwtConfig['expiration'];

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'sub' => $user->id,
            'role' => $user->role->value,
            'email' => $user->email
        ];

        $token = JWT::encode($payload, $secretKey, 'HS256');

        return [
            'token' => $token,
            'expires_in' => $jwtConfig['expiration'],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value
            ]
        ];
    }

    public function verifyEmail(string $token): void {
        $tokenData = $this->tokenRepository->findByToken($token);
        
        if (!$tokenData) {
            throw new HttpException("неверный код подтверждения", 400);
        }

        if ($tokenData['used_at'] !== null) {
            throw new HttpException("почта уже подтверждена", 400);
        }

        if (new DateTimeImmutable() > new DateTimeImmutable($tokenData['expires_at'])) {
            throw new HttpException("срок действия ссылки истек", 400);
        }

        $this->userRepository->verifyEmail((int)$tokenData['user_id']);
        $this->tokenRepository->markAsUsed((int)$tokenData['id']);

        $user = $this->userRepository->findById((int)$tokenData['user_id']);
        if ($user) {
            $this->guestRepository->linkUserToGuests($user->email, $user->id);
        }
    }
}