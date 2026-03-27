<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;

class AppUser extends Authenticatable
{
    // Kích hoạt Token Sanctum cho riêng Model này
    use HasApiTokens;

    // Chỉ định đúng database và table của bạn
    protected $connection = 'mysql3';
    protected $table = 'gc_users';

    // (Tùy chọn) Ẩn password khi trả về JSON
    protected $hidden = [
        'password',
    ];
}
