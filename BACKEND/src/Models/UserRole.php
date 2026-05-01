<?php
namespace App\Models;

enum UserRole: string {
    case ADMIN = 'ADMIN';
    case EDITOR = 'EDITOR';
    case USER = 'USER';
}