<?php
namespace App\Models;

enum EventStatus: string {
    case ACTIVE = 'ACTIVE';
    case CANCELED = 'CANCELED';
}