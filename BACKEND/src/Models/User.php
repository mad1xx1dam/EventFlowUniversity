<?php
namespace App\Models;

class User {
    public ?int $id = null;
    public string $name;
    public string $email;
    public string $password_hash;
    public UserRole $role;
    public bool $email_verified;
    public bool $enabled;
    public string $created_at;
    public string $updated_at;

    public static function fromArray(array $data): self {
        $user = new self();
        $user->id = (int)$data['id'];
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password_hash = $data['password_hash'];
        $user->role = UserRole::from($data['role_code']);
        $user->email_verified = (bool)$data['email_verified'];
        $user->enabled = (bool)$data['enabled'];
        $user->created_at = $data['created_at'];
        $user->updated_at = $data['updated_at'];
        return $user;
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'email_verified' => $this->email_verified,
            'enabled' => $this->enabled,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}