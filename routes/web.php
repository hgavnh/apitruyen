<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\CrawlerController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return 'Hello';
});

// Crawler API
Route::prefix('api/crawler')->group(function () {
    Route::post('/novel/store', [CrawlerController::class, 'storeNovel']);
    Route::post('/chapter/store', [CrawlerController::class, 'storeChapter']);
    Route::get('/otruyen', [CrawlerController::class, 'crawlOtruyen']);
});

// ===== ADMINCP (Unified Controller) =====
Route::prefix('admincp')->group(function () {
    // Auth
    Route::get('/login', [AdminController::class, 'loginForm']);
    Route::post('/login', [AdminController::class, 'login']);
    Route::get('/logout', [AdminController::class, 'logout']);

    // Dashboard
    Route::get('/', [AdminController::class, 'dashboard']);
    Route::get('/api/data', [AdminController::class, 'apiData']);

    // Novels
    Route::get('/novels', [AdminController::class, 'novelList']);
    Route::post('/novels/store', [AdminController::class, 'novelStore']);
    Route::get('/novels/delete/{id}', [AdminController::class, 'novelDelete']);

    // Chapters
    Route::get('/novels/{id}/chapters', [AdminController::class, 'chapterList']);
    Route::post('/novels/{id}/chapters/store', [AdminController::class, 'chapterStore']);
    Route::get('/chapters/get/{id}', [AdminController::class, 'chapterGet']); // AJAX get
    Route::post('/chapters/update/{id}', [AdminController::class, 'chapterUpdate']);
    Route::get('/chapters/delete/{id}', [AdminController::class, 'chapterDelete']);

    // Notifications
    Route::get('/notifications', [AdminController::class, 'notificationList']);
    Route::post('/notifications/store', [AdminController::class, 'notificationStore']);
    Route::get('/notifications/delete/{id}', [AdminController::class, 'notificationDelete']);

    // Reports
    Route::get('/reports', [AdminController::class, 'reportList']);
    Route::get('/reports/fixed/{id}', [AdminController::class, 'reportFixed']);
    Route::get('/reports/delete/{id}', [AdminController::class, 'reportDelete']);

    // Users
    Route::get('/users', [AdminController::class, 'userList']);
    Route::post('/users/store', [AdminController::class, 'userStore']);
    Route::post('/users/update/{id}', [AdminController::class, 'userUpdate']);
    Route::get('/users/delete/{id}', [AdminController::class, 'userDelete']);
    Route::post('/users/ban/{id}', [AdminController::class, 'banUser']);
    Route::get('/users/unban/{id}', [AdminController::class, 'unbanUser']);
    Route::get('/users/quick-ban/{id}', [AdminController::class, 'quickBan']);

    // IP Blocking
    Route::get('/block/{ip}', [AdminController::class, 'blockIp']);
    Route::get('/unblock/{ip}', [AdminController::class, 'unblockIp']);

    // NEW: Comments
    Route::get('/comments', [AdminController::class, 'commentList']);
    Route::get('/comments/delete/{id}', [AdminController::class, 'commentDelete']);

    // NEW: Cultivation Levels
    Route::get('/cultivation', [AdminController::class, 'cultivationList']);
    Route::post('/cultivation/store', [AdminController::class, 'cultivationStore']);
    Route::post('/cultivation/update/{id}', [AdminController::class, 'cultivationUpdate']);
    Route::get('/cultivation/delete/{id}', [AdminController::class, 'cultivationDelete']);

    // NEW: App Versions
    Route::get('/versions', [AdminController::class, 'versionList']);
    Route::post('/versions/store', [AdminController::class, 'versionStore']);
    Route::post('/versions/update/{id}', [AdminController::class, 'versionUpdate']);
    Route::get('/versions/delete/{id}', [AdminController::class, 'versionDelete']);

    // Crawler UI
    Route::get('/crawler', [AdminController::class, 'crawlerForm']);
    Route::post('/crawler/run', [AdminController::class, 'crawlerRun']);
    Route::post('/crawler/otruyen-run', [AdminController::class, 'crawlerOtruyenRun']);
    Route::get('/crawler/proxy', [AdminController::class, 'crawlerProxy']);

    // NEW: Ad Config Management
    Route::get('/ads', [AdminController::class, 'adList']);
    Route::post('/ads/store', [AdminController::class, 'adStore']);
    Route::post('/ads/update/{id}', [AdminController::class, 'adUpdate']);
    Route::get('/ads/delete/{id}', [AdminController::class, 'adDelete']);

    // Cache Management
    Route::get('/cache', [AdminController::class, 'cacheManager']);
    Route::post('/cache/clear', [AdminController::class, 'clearGameCache']);
    Route::post('/cache/stats', [AdminController::class, 'clearStatsCache']);
});

// ===== CLIENT API (ApiController) =====
Route::get('/app-version', [ApiController::class, 'appVersion']);
Route::get('/link', [ApiController::class, 'link']);
Route::get('/notifications', [ApiController::class, 'notifications']);
Route::get('/ad-configs', [ApiController::class, 'adConfigs']);
Route::get('/rank/users', [ApiController::class, 'rankUsers']);
Route::post('/rate', [ApiController::class, 'ratePost']);
Route::get('/rate/{novel_id}', [ApiController::class, 'rateGet']);
Route::post('/report', [ApiController::class, 'report']);
Route::post('/referral', [ApiController::class, 'referral']);
Route::post('/comment', [ApiController::class, 'commentPost']);
Route::get('/comments/{novel_id}', [ApiController::class, 'commentsGet']);
Route::get('/comment/reply/{id}', [ApiController::class, 'replyGet']);
Route::get('/info/{id}', [ApiController::class, 'info']);
Route::get('/genre/{id}', [ApiController::class, 'genre']);
Route::get('/novels', [ApiController::class, 'novels']);
Route::get('/slider', [ApiController::class, 'slider']);
Route::get('/novels/news', [ApiController::class, 'news']);
Route::get('/novels/{id}/chapters', [ApiController::class, 'chapters']);
Route::post('/history', [ApiController::class, 'historyPost']);
Route::get('/history/remove', [ApiController::class, 'historyRemove']);
Route::get('/history/{user_id}', [ApiController::class, 'historyGet']);
Route::get('/search', [ApiController::class, 'search']);
Route::post('/register', [ApiController::class, 'register']);
Route::post('/forgot-password/request', [ApiController::class, 'requestOtp']);
Route::post('/forgot-password/reset', [ApiController::class, 'verifyOtpAndReset']);
Route::get('/admincp/add-otp-columns', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        $table = 'gc_users';
        $results = [];

        if (empty($db->select("SHOW COLUMNS FROM `$table` LIKE 'otp_code'"))) {
            $db->statement("ALTER TABLE `$table` ADD COLUMN `otp_code` VARCHAR(10) AFTER `password` ");
            $results[] = "Added 'otp_code'";
        }
        if (empty($db->select("SHOW COLUMNS FROM `$table` LIKE 'otp_expires_at'"))) {
            $db->statement("ALTER TABLE `$table` ADD COLUMN `otp_expires_at` DATETIME AFTER `otp_code` ");
            $results[] = "Added 'otp_expires_at'";
        }
        return implode(", ", $results) ?: "OTP columns already exist";
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});
Route::post('/user/update', [ApiController::class, 'userUpdate']);
Route::post('/favorite/add', [ApiController::class, 'favoriteAdd']);
Route::post('/favorite/remove', [ApiController::class, 'favoriteRemove']);
Route::get('/favorites/{user_id}', [ApiController::class, 'favoritesGet']);
Route::get('/favorite/check', [ApiController::class, 'favoriteCheck']);
Route::post('/users/login', [ApiController::class, 'mobileLogin']);
Route::post('/fcm-token', [ApiController::class, 'updateFcmToken']);
// Utility to setup Pet System Tables
Route::get('/admincp/setup-pets', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        
        // table: gc_pet_species
        $db->statement("CREATE TABLE IF NOT EXISTS gc_pet_species (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            base_hp INT DEFAULT 100,
            base_atk INT DEFAULT 10,
            base_def INT DEFAULT 5,
            image_url TEXT,
            price_xu INT DEFAULT 1000,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // table: gc_user_pets
        $db->statement("CREATE TABLE IF NOT EXISTS gc_user_pets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            species_id INT NOT NULL,
            nickname VARCHAR(255),
            level INT DEFAULT 1,
            exp INT DEFAULT 0,
            current_hp INT,
            atk INT,
            def INT,
            status VARCHAR(50) DEFAULT 'idle',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // table: gc_pet_battles
        $db->statement("CREATE TABLE IF NOT EXISTS gc_pet_battles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            pet_id INT NOT NULL,
            opponent_type VARCHAR(50),
            opponent_id INT,
            result VARCHAR(20),
            log TEXT,
            reward_xu INT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // table: gc_pet_items
        $db->statement("CREATE TABLE IF NOT EXISTS gc_pet_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            price_xu INT DEFAULT 0,
            image_url VARCHAR(255)
        )");

        // table: gc_user_pet_items
        $db->statement("CREATE TABLE IF NOT EXISTS gc_user_pet_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            item_id INT NOT NULL,
            quantity INT DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");

        // table: gc_user_daily_train
        $db->statement("CREATE TABLE IF NOT EXISTS gc_user_daily_train (
            user_id INT PRIMARY KEY,
            count INT DEFAULT 0,
            last_train_date DATE
        )");

        // table: gc_user_heroes (Main Character)
        $db->statement("CREATE TABLE IF NOT EXISTS gc_user_heroes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            level INT DEFAULT 1,
            exp INT DEFAULT 0,
            hp INT DEFAULT 500,
            atk INT DEFAULT 50,
            def INT DEFAULT 30,
            image_url VARCHAR(255),
            gender VARCHAR(20),
            skill_name VARCHAR(100),
            skill_desc TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // table: gc_pet_equipment (Templates)
        $db->statement("CREATE TABLE IF NOT EXISTS gc_pet_equipment (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            type VARCHAR(50), -- weapon, armor, accessory
            atk_bonus INT DEFAULT 0,
            def_bonus INT DEFAULT 0,
            hp_bonus INT DEFAULT 0,
            price_xu INT DEFAULT 0,
            image_url VARCHAR(255)
        )");

        // table: gc_user_equipment (Inventory & Equipped)
        $db->statement("CREATE TABLE IF NOT EXISTS gc_user_equipment (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            equip_id INT NOT NULL,
            owner_id INT DEFAULT 0, -- 0: inventory, >0: pet_id or -1: hero
            owner_type VARCHAR(20) DEFAULT 'inventory', -- inventory, pet, hero
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        // table: gc_user_formation
        $db->statement("CREATE TABLE IF NOT EXISTS gc_user_formation (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            target_id INT NOT NULL, -- pet_id or -1 for hero
            target_type VARCHAR(20), -- pet, hero
            position_index INT DEFAULT 0 -- 0-5 (chessboard slots)
        )");

        // Seed some base pets if empty
        if ($db->table('gc_pet_species')->count() == 0) {
            $db->table('gc_pet_species')->insert([
                ['name' => 'Hỏa Kỳ Lân', 'description' => 'Linh thú hệ hỏa, tấn công cực mạnh.', 'base_hp' => 120, 'base_atk' => 25, 'base_def' => 10, 'price_xu' => 5000, 'image_url' => 'hoa_ky_lan.png'],
                ['name' => 'Băng Phượng Hoàng', 'description' => 'Linh thú hệ băng, tốc độ và phòng thủ cao.', 'base_hp' => 100, 'base_atk' => 18, 'base_def' => 15, 'price_xu' => 5000, 'image_url' => 'bang_phuong_hoang.png'],
                ['name' => 'Thanh Long', 'description' => 'Thần thú toàn năng, chỉ số cân bằng.', 'base_hp' => 150, 'base_atk' => 20, 'base_def' => 12, 'price_xu' => 8000, 'image_url' => 'thanh_long_dragon.png'],
                ['name' => 'Tiểu Miêu', 'description' => 'Thú cưng khởi đầu, dễ nuôi.', 'base_hp' => 80, 'base_atk' => 12, 'base_def' => 5, 'price_xu' => 500, 'image_url' => 'tieu_mieu_petBase.png'],
            ]);
        }

        // Seed some items if empty
        if ($db->table('gc_pet_items')->count() == 0) {
            $db->table('gc_pet_items')->insert([
                ['name' => 'Thẻ Càn Quét', 'description' => 'Dùng để tiếp tục luyện tập khi đã hết lượt miễn phí trong ngày.', 'price_xu' => 200, 'image_url' => 'sweep_ticket.png'],
                ['name' => 'Thức Ăn Cao Cấp', 'description' => 'Tăng gấp đôi EXP khi cho linh thú ăn.', 'price_xu' => 500, 'image_url' => 'premium_food.png'],
            ]);
        }

        // Seed some equipment if empty
        if ($db->table('gc_pet_equipment')->count() == 0) {
            $db->table('gc_pet_equipment')->insert([
                ['name' => 'Kiếm Gỗ', 'type' => 'weapon', 'atk_bonus' => 10, 'def_bonus' => 0, 'hp_bonus' => 0, 'price_xu' => 1000, 'image_url' => 'wooden_sword.png'],
                ['name' => 'Giáp Da', 'type' => 'armor', 'atk_bonus' => 0, 'def_bonus' => 10, 'hp_bonus' => 50, 'price_xu' => 1200, 'image_url' => 'leather_armor.png'],
                ['name' => 'Nhẫn Hỏa Long', 'type' => 'accessory', 'atk_bonus' => 20, 'def_bonus' => 5, 'hp_bonus' => 0, 'price_xu' => 3000, 'image_url' => 'fire_ring.png'],
                ['name' => 'Bao Tay Vải', 'type' => 'gloves', 'atk_bonus' => 2, 'def_bonus' => 2, 'hp_bonus' => 0, 'price_xu' => 500, 'image_url' => 'cloth_gloves.png'],
                ['name' => 'Quần Vải', 'type' => 'pants', 'atk_bonus' => 0, 'def_bonus' => 5, 'hp_bonus' => 20, 'price_xu' => 600, 'image_url' => 'cloth_pants.png'],
                ['name' => 'Giày Vải', 'type' => 'boots', 'atk_bonus' => 0, 'def_bonus' => 3, 'hp_bonus' => 10, 'price_xu' => 400, 'image_url' => 'cloth_boots.png'],
                ['name' => 'Ngựa Cỏ', 'type' => 'mount', 'atk_bonus' => 5, 'def_bonus' => 5, 'hp_bonus' => 100, 'price_xu' => 2000, 'image_url' => 'grass_horse.png'],
            ]);
        }

        // Auto Migration: Add missing columns
        $tableName = 'gc_user_heroes';
        $columnName = 'gender';
        $exists = $db->select("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
        if (empty($exists)) {
            $db->statement("ALTER TABLE `$tableName` ADD COLUMN `$columnName` VARCHAR(20) AFTER `image_url` ");
        }

        $columnExp = 'exp';
        $existsExp = $db->select("SHOW COLUMNS FROM `$tableName` LIKE '$columnExp'");
        if (empty($existsExp)) {
            $db->statement("ALTER TABLE `$tableName` ADD COLUMN `$columnExp` INT DEFAULT 0 AFTER `level` ");
        }

        return "Pet System tables updated successfully.";
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/admincp/update-equipment-data', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        
        $newItems = [
            ['name' => 'Bao Tay Vải', 'type' => 'gloves', 'atk_bonus' => 2, 'def_bonus' => 2, 'hp_bonus' => 0, 'price_xu' => 500, 'image_url' => 'cloth_gloves.png'],
            ['name' => 'Quần Vải', 'type' => 'pants', 'atk_bonus' => 0, 'def_bonus' => 5, 'hp_bonus' => 20, 'price_xu' => 600, 'image_url' => 'cloth_pants.png'],
            ['name' => 'Giày Vải', 'type' => 'boots', 'atk_bonus' => 0, 'def_bonus' => 3, 'hp_bonus' => 10, 'price_xu' => 400, 'image_url' => 'cloth_boots.png'],
            ['name' => 'Ngựa Cỏ', 'type' => 'mount', 'atk_bonus' => 5, 'def_bonus' => 5, 'hp_bonus' => 100, 'price_xu' => 2000, 'image_url' => 'grass_horse.png'],
        ];

        $addedCount = 0;
        foreach ($newItems as $item) {
            $exists = $db->table('gc_pet_equipment')->where('name', $item['name'])->exists();
            if (!$exists) {
                $db->table('gc_pet_equipment')->insert($item);
                $addedCount++;
            }
        }

        return "Successfully added $addedCount new equipment items to the database.";
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/admincp/add-border-column', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        $tables = ['gc_pet_species', 'gc_pet_equipment', 'gc_user_heroes', 'gc_pet_items'];
        $results = [];

        foreach ($tables as $table) {
            $exists = $db->select("SHOW COLUMNS FROM `$table` LIKE 'border'");
            if (empty($exists)) {
                $db->statement("ALTER TABLE `$table` ADD COLUMN `border` INT DEFAULT 0");
                $results[] = "Added 'border' to $table";
            } else {
                $results[] = "'border' already exists in $table";
            }
        }

        return implode("<br>", $results);
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/admincp/check-api-logs-columns', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        $columns = $db->select("SHOW COLUMNS FROM `gc_api_logs` ");
        return response()->json($columns);
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/admincp/migrate-api-logs', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        $table = 'gc_api_logs';
        
        $results = [];
        
        // Add hits column
        $existsHits = $db->select("SHOW COLUMNS FROM `$table` LIKE 'hits'");
        if (empty($existsHits)) {
            $db->statement("ALTER TABLE `$table` ADD COLUMN `hits` INT DEFAULT 1");
            $results[] = "Added 'hits' column";
        }

        // Add updated_at column
        $existsUpdated = $db->select("SHOW COLUMNS FROM `$table` LIKE 'updated_at'");
        if (empty($existsUpdated)) {
            $db->statement("ALTER TABLE `$table` ADD COLUMN `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            $results[] = "Added 'updated_at' column";
        }
        
        // Optional: Remove old redundant logs to clear some space
        // $db->table($table)->where('created_at', '<', now()->subDays(7))->delete();

        return implode("<br>", $results) ?: "No changes needed";
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/admincp/clear-api-logs', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        $db->table('gc_api_logs')->truncate();
        return response()->json(['status' => true, 'message' => 'Logs cleared successfully']);
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/admincp/add-fcm-token-column', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        $table = 'gc_users';
        $exists = $db->select("SHOW COLUMNS FROM `$table` LIKE 'fcm_token'");
        if (empty($exists)) {
            $db->statement("ALTER TABLE `$table` ADD COLUMN `fcm_token` TEXT AFTER `avatar` ");
            return "Successfully added 'fcm_token' to $table";
        } else {
            return "'fcm_token' already exists in $table";
        }
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/admincp/setup-dungeons', function () {
    try {
        $db = \Illuminate\Support\Facades\DB::connection('mysql3');
        
        $db->statement("CREATE TABLE IF NOT EXISTS gc_pet_dungeons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            min_level INT DEFAULT 1,
            hp_opponent INT DEFAULT 500,
            atk_opponent INT DEFAULT 20,
            def_opponent INT DEFAULT 10,
            reward_xu INT DEFAULT 100,
            reward_exp INT DEFAULT 50,
            image_url TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $existing = $db->table('gc_pet_dungeons')->count();
        if ($existing == 0) {
            $db->table('gc_pet_dungeons')->insert([
                ['name' => 'Rừng Sương Mù', 'description' => 'Một khu rừng đầy sương mù, nơi ẩn náu của các sinh vật cấp thấp.', 'min_level' => 1, 'hp_opponent' => 500, 'atk_opponent' => 20, 'def_opponent' => 10, 'reward_xu' => 200, 'reward_exp' => 50, 'image_url' => 'foggy_forest.png'],
                ['name' => 'Tháp Quỷ', 'description' => 'Ngôi tháp cổ ám ảnh bởi những linh hồn chiến binh quá cố.', 'min_level' => 10, 'hp_opponent' => 1500, 'atk_opponent' => 50, 'def_opponent' => 30, 'reward_xu' => 500, 'reward_exp' => 150, 'image_url' => 'demon_tower.png'],
                ['name' => 'Ma Giới', 'description' => 'Vùng đất của quỷ dữ, nơi chỉ dành cho những anh hùng thực thụ.', 'min_level' => 30, 'hp_opponent' => 5000, 'atk_opponent' => 150, 'def_opponent' => 80, 'reward_xu' => 2000, 'reward_exp' => 500, 'image_url' => 'demon_realm.png'],
            ]);
        }
        
        return "Dungeon table created and seeded successfully.";
    } catch (\Exception $e) {
        return "Error: " . $e->getMessage();
    }
});

Route::get('/users', [ApiController::class, 'checkToken']);

// Pet System API
use App\Http\Controllers\PetController;
Route::get('/pet/species', [PetController::class, 'getSpecies']);
Route::get('/pet/list', [PetController::class, 'getMyPets']);
Route::get('/pet/opponents', [PetController::class, 'getOpponents']);
Route::post('/pet/summon', [PetController::class, 'summonPet']);
Route::post('/pet/feed/{id}', [PetController::class, 'feedPet']);
Route::post('/pet/train/{id}', [PetController::class, 'train']);
Route::post('/pet/battle/{id}', [PetController::class, 'battle']);
Route::get('/pet/shop', [PetController::class, 'getShopItems']);
Route::post('/pet/buy-item', [PetController::class, 'buyItem']);
Route::post('/pet/sell-item', [PetController::class, 'sellItem']);
Route::post('/pet/upgrade', [PetController::class, 'upgradePet']);
Route::get('/pet/stats', [PetController::class, 'getDailyStats']);
Route::get('/pet/hero', [PetController::class, 'getHero']);
Route::post('/pet/hero/update', [PetController::class, 'updateHero']);
Route::get('/pet/inventory/equipment', [PetController::class, 'getEquipmentInventory']);
Route::post('/pet/equipment/equip', [PetController::class, 'equipItem']);
Route::get('/pet/formation', [PetController::class, 'getFormation']);
Route::post('/pet/formation/update', [PetController::class, 'updateFormation']);
Route::get('/pet/dungeons', [PetController::class, 'getDungeons']);
Route::post('/pet/dungeon/enter/{id}', [PetController::class, 'enterDungeon']);

// ===== CACHE MANAGEMENT =====
use Illuminate\Support\Facades\Cache;
Route::get('/admincp/clear-game-cache', function () {
    Cache::forget('game:pet:species');
    Cache::forget('game:pet:shop');
    Cache::forget('game:pet:dungeons');
    return response()->json(['status' => true, 'message' => 'Game cache cleared!']);
});
