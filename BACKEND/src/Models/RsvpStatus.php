<?php
namespace App\Models;

enum RsvpStatus: string {
    case PENDING = 'PENDING';
    case ACCEPTED = 'ACCEPTED';
    case DECLINED = 'DECLINED';
}