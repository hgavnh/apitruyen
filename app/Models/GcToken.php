<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class GcToken extends SanctumPersonalAccessToken
{
    // Nếu bạn muốn lưu token thẳng vào db mysql3 luôn thì bật dòng này:
    protected $connection = 'mysql3';
    
    // Tên bảng mới của bạn
    protected $table = 'gc_tokens';
}
