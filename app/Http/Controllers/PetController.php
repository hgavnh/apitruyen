<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Schema\Blueprint;

class PetController extends Controller
{
    private function checkAuth(Request $request)
    {
        $tokenString = $request->bearerToken();
        if (!$tokenString) return null;
        
        $tokenRecord = DB::connection('mysql3')->table('gc_tokens')
            ->where('token', hash('sha256', explode('|', $tokenString)[1] ?? $tokenString))
            ->first();
            
        if (!$tokenRecord) return null;
        
        return DB::connection('mysql3')->table('gc_users')->where('id', $tokenRecord->tokenable_id)->first();
    }

    public function getMyPets(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        // Self-heal: Ensure required columns exist
        try {
            if (!Schema::connection('mysql3')->hasColumn('gc_user_pets', 'stars')) {
                Schema::connection('mysql3')->table('gc_user_pets', function ($table) {
                    $table->integer('stars')->default(0);
                });
            }
            if (!Schema::connection('mysql3')->hasColumn('gc_pet_species', 'border')) {
                Schema::connection('mysql3')->table('gc_pet_species', function ($table) {
                    $table->integer('border')->default(0);
                });
            }
            if (!Schema::connection('mysql3')->hasColumn('gc_pet_items', 'border')) {
                Schema::connection('mysql3')->table('gc_pet_items', function ($table) {
                    $table->integer('border')->default(0);
                });
            }
            if (!Schema::connection('mysql3')->hasColumn('gc_user_heroes', 'border')) {
                Schema::connection('mysql3')->table('gc_user_heroes', function ($table) {
                    $table->integer('border')->default(0);
                });
            }
            if (!Schema::connection('mysql3')->hasColumn('gc_pet_equipment', 'border')) {
                Schema::connection('mysql3')->table('gc_pet_equipment', function ($table) {
                    $table->integer('border')->default(0);
                });
            }
        } catch (\Exception $e) {}

        $pets = DB::connection('mysql3')->table('gc_user_pets as up')
            ->join('gc_pet_species as ps', 'up.species_id', '=', 'ps.id')
            ->where('up.user_id', $user->id)
            ->select('up.*', 'ps.name as species_name', 'ps.description as species_desc', 'ps.image_url', 'ps.border')
            ->get()->map(function($pet) use ($user) {
                $pet->equipment = $this->getEquips($user->id, $pet->id, 'pet');
                return $pet;
            });

        return response()->json(['status' => true, 'data' => $pets]);
    }

    public function getSpecies()
    {
        $species = Cache::remember('game:pet:species', 3600, function () {
            return DB::connection('mysql3')->table('gc_pet_species')->get();
        });
        return response()->json(['status' => true, 'data' => $species]);
    }

    public function getOpponents(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        // Find other users' Heroes instead of just pets
        $opponents = DB::connection('mysql3')->table('gc_user_heroes as h')
            ->join('gc_users as u', 'h.user_id', '=', 'u.id')
            ->where('h.user_id', '!=', $user->id)
            ->select('h.*', 'u.display_name as owner_name')
            ->inRandomOrder()
            ->limit(10)
            ->get();

        return response()->json(['status' => true, 'data' => $opponents]);
    }

    public function summonPet(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $speciesId = $request->input('species_id');
        $species = DB::connection('mysql3')->table('gc_pet_species')->where('id', $speciesId)->first();

        if (!$species) return response()->json(['status' => false, 'message' => 'Linh thú không tồn tại']);

        if ($user->xu < $species->price_xu) {
            return response()->json(['status' => false, 'message' => 'Bạn không đủ Xu để triệu hồi linh thú này']);
        }

        // Deduct Xu
        DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->decrement('xu', $species->price_xu);

        // Add Pet
        $petId = DB::connection('mysql3')->table('gc_user_pets')->insertGetId([
            'user_id' => $user->id,
            'species_id' => $species->id,
            'nickname' => $species->name,
            'level' => 1,
            'exp' => 0,
            'current_hp' => $species->base_hp,
            'atk' => $species->base_atk,
            'def' => $species->base_def,
            'stars' => 0,
            'created_at' => now()
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Triệu hồi thành công ' . $species->name,
            'pet_id' => $petId
        ]);
    }

    public function feedPet(Request $request, $id)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        // Self-heal: Add exp_gain column to gc_pet_items if missing
        try {
            if (!Schema::connection('mysql3')->hasColumn('gc_pet_items', 'exp_gain')) {
                Schema::connection('mysql3')->table('gc_pet_items', function (Blueprint $table) {
                    $table->integer('exp_gain')->default(50);
                });
                
                // Update default values based on common items
                DB::connection('mysql3')->table('gc_pet_items')->where('name', 'like', '%Thường%')->update(['exp_gain' => 50]);
                DB::connection('mysql3')->table('gc_pet_items')->where('name', 'like', '%Cao Cấp%')->update(['exp_gain' => 150]);
                DB::connection('mysql3')->table('gc_pet_items')->where('name', 'like', '%Thần Cấp%')->update(['exp_gain' => 500]);
                DB::connection('mysql3')->table('gc_pet_items')->where('name', 'like', '%Truyền Thuyết%')->update(['exp_gain' => 1200]);
            }
        } catch (\Exception $e) {}

        $itemId = $request->input('item_id'); 
        $foodType = $request->input('food_type'); // 'normal' or 'premium'

        $pet = DB::connection('mysql3')->table('gc_user_pets')->where('id', $id)->where('user_id', $user->id)->first();
        if (!$pet) return response()->json(['status' => false, 'message' => 'Linh thú không tìm thấy']);

        $expGain = 0;

        if ($itemId) {
            // Case 1: Use item from inventory (Fixed Exp from DB)
            $userItem = DB::connection('mysql3')->table('gc_user_pet_items')
                ->where('user_id', $user->id)
                ->where('item_id', $itemId)
                ->where('quantity', '>', 0)
                ->first();
            
            if (!$userItem) return response()->json(['status' => false, 'message' => 'Bạn không còn vật phẩm này trong túi đồ']);

            // Deduct item ONLY
            DB::connection('mysql3')->table('gc_user_pet_items')->where('id', $userItem->id)->decrement('quantity', 1);

            $itemInfo = DB::connection('mysql3')->table('gc_pet_items')->where('id', $itemId)->first();
            $expGain = $itemInfo->exp_gain ?? 50; // Use fixed EXP from column

        } else if ($foodType) {
            // Case 2: Use Xu directly (Keep constant for direct Xu too)
            $cost = ($foodType == 'premium') ? 200 : 50;
            if ($user->xu < $cost) return response()->json(['status' => false, 'message' => "Bạn không đủ $cost Xu"]);

            // Deduct Xu
            DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->decrement('xu', $cost);
            
            $expGain = ($foodType == 'premium') ? 150 : 50; // Fixed values for direct Xu feeding
        } else {
            return response()->json(['status' => false, 'message' => 'Chưa chọn phương thức cho ăn']);
        }

        $newExp = $pet->exp + $expGain;
        $newLevel = $pet->level;
        $newAtk = $pet->atk;
        $newDef = $pet->def;
        $newHp = $pet->current_hp;

        $leveledUp = false;
        while ($newExp >= ($newLevel * 100)) {
            $newExp -= ($newLevel * 100);
            $newLevel++;
            $newAtk += rand(2, 5);
            $newDef += rand(1, 3);
            $newHp += rand(10, 20);
            $leveledUp = true;
        }

        DB::connection('mysql3')->table('gc_user_pets')->where('id', $id)->update([
            'exp' => $newExp,
            'level' => $newLevel,
            'atk' => $newAtk,
            'def' => $newDef,
            'current_hp' => $newHp
        ]);

        $updatedPet = DB::connection('mysql3')->table('gc_user_pets as up')
            ->join('gc_pet_species as ps', 'up.species_id', '=', 'ps.id')
            ->where('up.id', $id)
            ->select('up.*', 'ps.name as species_name', 'ps.description as species_desc', 'ps.image_url', 'ps.border')
            ->first();
        if ($updatedPet) {
          $updatedPet->equipment = $this->getEquips($user->id, $id, 'pet');
        }

        $userXu = DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->value('xu');

        return response()->json([
            'status' => true, 
            'message' => $leveledUp ? 'Chúc mừng! Linh thú đã thăng cấp lên ' . $newLevel : 'Linh thú đã ăn ngon miệng và nhận được ' . $expGain . ' EXP',
            'exp_gain' => $expGain,
            'leveled_up' => $leveledUp,
            'updated_pet' => $updatedPet,
            'user_xu' => $userXu
        ]);
    }

    public function battle(Request $request, $id)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        // Fetch Main Player's Tactical Data
        $hero = DB::connection('mysql3')->table('gc_user_heroes')->where('user_id', $user->id)->first();
        if (!$hero) { $this->getHero($request); $hero = DB::connection('mysql3')->table('gc_user_heroes')->where('user_id', $user->id)->first(); }

        $formation = DB::connection('mysql3')->table('gc_user_formation')->where('user_id', $user->id)->orderBy('position_index')->get();
        if ($formation->isEmpty()) {
            return response()->json(['status' => false, 'message' => 'Bạn chưa sắp xếp giàn trận! Hãy vào mục Giàn Trận để chuẩn bị.']);
        }

        $opponentId = $request->input('opponent_pet_id'); // This is user_id for PvP, or pet_id for PvE
        $isPvP = $request->has('opponent_pet_id'); // If ID is provided, assume it's PvP for now, or refine based on logic

        // 1. Calculate Player Team Total Stats
        $playerTeam = $this->calculateTeamStats($user->id);
        
        $opponentTeam = null;
        $oppUser = null;
        $oppImage = null;

        if ($isPvP) {
            $oppHero = DB::connection('mysql3')->table('gc_user_heroes')->where('id', $opponentId)->first();
            if (!$oppHero) return response()->json(['status' => false, 'message' => 'Đối thủ không tồn tại']);
            $oppUser = DB::connection('mysql3')->table('gc_users')->where('id', $oppHero->user_id)->first();
            $oppImage = $oppHero->image_url;
            $opponentTeam = $this->calculateTeamStats($oppHero->user_id);
        } else {
            // Legacy/PvE: Battle against a single wild pet (if id is a pet species or something)
            // For now, let's assume all battle calls with ID are PvP against Heroes
            return response()->json(['status' => false, 'message' => 'Tính năng PvE đang được bảo trì']);
        }

        // 3. Battle Simulation
        $logs = [];
        $logs[] = "⚔️ TRẬN CHIẾN BẮT ĐẦU!";
        $logs[] = "🛡️ " . $user->display_name . " mang theo đội hình [" . count($playerTeam['units']) . " thành viên].";
        $logs[] = "🛡️ " . $oppUser->display_name . " mang theo đội hình [" . count($opponentTeam['units']) . " thành viên].";
        
        $pAtk = $playerTeam['total_atk'] ?? 0;
        $pHp = $playerTeam['total_hp'] ?? 0;
        $pDef = $playerTeam['total_def'] ?? 0;

        $oAtk = $opponentTeam['total_atk'] ?? 0;
        $oHp = $opponentTeam['total_hp'] ?? 0;
        $oDef = $opponentTeam['total_def'] ?? 0;

        $pCurrentHp = $pHp;
        $oCurrentHp = $oHp;
        $round = 1;
        $winner = null;

        while ($round <= 20 && $pCurrentHp > 0 && $oCurrentHp > 0) {
            $logs[] = "--- Hiệp $round ---";
            
            // Player attacks Opponent
            $pDmg = max(5, $pAtk - ($oDef * 0.5));
            $oCurrentHp -= $pDmg;
            $logs[] = "🗡️ " . $user->display_name . " tấn công, gây " . round($pDmg) . " sát thương. (Địch còn " . max(0, round($oCurrentHp)) . " HP)";
            
            if ($oCurrentHp <= 0) {
                $winner = 'player';
                $logs[] = "🏆 " . $oppUser->display_name . " đã gục ngã!";
                break;
            }

            // Opponent attacks Player
            $oDmg = max(5, $oAtk - ($pDef * 0.5));
            $pCurrentHp -= $oDmg;
            $logs[] = "💥 " . $oppUser->display_name . " phản công, gây " . round($oDmg) . " sát thương. (Bạn còn " . max(0, round($pCurrentHp)) . " HP)";
            
            if ($pCurrentHp <= 0) {
                $winner = 'opponent';
                $logs[] = "💀 Đội hình của bạn đã bị quét sạch!";
                break;
            }
            
            $round++;
        }

        if (!$winner) $winner = $pCurrentHp > $oCurrentHp ? 'player' : 'opponent';

        $reward = 0;
        $resultText = "";
        $oppLevel = $oppPet->level ?? 1;
        if ($winner == 'player') {
            $reward = 100 + ($oppLevel * 50);
            $resultText = "CHIẾN THẮNG!";
            DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->increment('xu', $reward);
            // Give some exp too
            $this->feedPetSilent($id, 50); 
        } else {
            $resultText = "THẤT BẠI!";
        }

        $battleLog = implode("\n", $logs);
        
        DB::connection('mysql3')->table('gc_pet_battles')->insert([
            'user_id' => $user->id,
            'pet_id' => $id,
            'opponent_type' => 'pvp',
            'opponent_id' => $opponentPetId ?? 0,
            'result' => $resultText,
            'log' => $battleLog,
            'reward_xu' => $reward,
            'created_at' => now()
        ]);

        return response()->json([
            'status' => true,
            'result' => $resultText,
            'reward' => $reward,
            'log' => $battleLog,
            'opponent_image' => $oppImage,
            'player_units' => $playerTeam['units'],
            'opponent_units' => $opponentTeam['units']
        ]);
    }

    public function train(Request $request, $id)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $zoneId = $request->input('zone_id', 1);
        $zones = [
            1 => ['name' => 'Rừng Nguyên Sinh', 'min_lvl' => 1, 'max_lvl' => 10, 'exp_mult' => 1.0],
            2 => ['name' => 'Hang Động Quỷ', 'min_lvl' => 10, 'max_lvl' => 30, 'exp_mult' => 2.0],
            3 => ['name' => 'Núi Băng', 'min_lvl' => 30, 'max_lvl' => 100, 'exp_mult' => 4.0],
        ];
        $zone = $zones[$zoneId] ?? $zones[1];
        $myPet = DB::connection('mysql3')->table('gc_user_pets')->where('id', $id)->where('user_id', $user->id)->first();
        
        if (!$myPet) return response()->json(['status' => false, 'message' => 'Linh thú không tìm thấy']);
        if ($myPet->level < $zone['min_lvl']) return response()->json(['status' => false, 'message' => 'Linh thú chưa đủ cấp để vào ' . $zone['name']]);

        // Daily Limit Check
        $today = date('Y-m-d');
        $dailyRecord = DB::connection('mysql3')->table('gc_user_daily_train')->where('user_id', $user->id)->first();
        
        $countToday = 0;
        if ($dailyRecord && $dailyRecord->last_train_date == $today) {
            $countToday = $dailyRecord->count;
        } else {
            // Reset for new day
            DB::connection('mysql3')->table('gc_user_daily_train')->updateOrInsert(
                ['user_id' => $user->id],
                ['count' => 0, 'last_train_date' => $today]
            );
        }

        $freeLimit = 10;
        $useItem = false;
        if ($countToday >= $freeLimit) {
            // Check for Sweep Ticket (Item ID 1)
            $ticket = DB::connection('mysql3')->table('gc_user_pet_items')
                ->where('user_id', $user->id)
                ->where('item_id', 1) // Thẻ Càn Quét
                ->where('quantity', '>', 0)
                ->first();

            if (!$ticket) {
                return response()->json([
                    'status' => false, 
                    'message' => 'Bạn đã hết lượt luyện tập miễn phí (10/10). Hãy mua Thẻ Càn Quét trong Cửa Hàng để tiếp tục!',
                    'limit_reached' => true
                ]);
            }
            $useItem = true;
        }

        if ($useItem) {
            DB::connection('mysql3')->table('gc_user_pet_items')
                ->where('user_id', $user->id)
                ->where('item_id', 1)
                ->decrement('quantity', 1);
        }

        // Increment daily count
        DB::connection('mysql3')->table('gc_user_daily_train')
            ->where('user_id', $user->id)
            ->increment('count', 1);

        $playerTeam = $this->calculateTeamStats($user->id);

        // Training simulation log
        $logs = [];
        $logs[] = "🏃 Bắt đầu buổi luyện tập tại [" . $zone['name'] . "]";
        $logs[] = "🎯 Mục tiêu: Nâng cao kinh nghiệm thực chiến.";
        
        $trainingSteps = [
            "Đội hình thực hiện bài tập thể lực...",
            "Tập trung tinh thần, rèn luyện kỹ năng đặc biệt...",
            "Đối đầu với bia tập giả lập...",
            "Vượt qua các chướng ngại vật trong khu vực...",
            "Tích lũy kinh nghiệm từ môi trường xung quanh..."
        ];
        
        shuffle($trainingSteps);
        foreach (array_slice($trainingSteps, 0, 3) as $step) {
            $logs[] = "✨ " . $step;
        }

        $expGain = rand(30, 80) * $zone['exp_mult'];
        $logs[] = "✅ Buổi luyện tập kết thúc tốt đẹp!";
        $logs[] = "📈 Toàn đội nhận được " . $expGain . " EXP.";

        // Special logic: Feed allPets in formation? For now, just the main pet or all?
        // User said "nuôi thú", let's feed the main one passed in ID.
        $this->feedPetSilent($id, $expGain);

        return response()->json([
            'status' => true,
            'result' => "HUẤN LUYỆN XONG!",
            'reward' => 0,
            'log' => implode("\n", $logs),
            'opponent_image' => 'training_dummy.png',
            'player_units' => $playerTeam['units'],
            'opponent_units' => [
                ['name' => 'Bù Nhìn', 'image_url' => 'training_dummy.png', 'hp' => 999, 'atk' => 0, 'def' => 0, 'pos' => 4]
            ],
            'message' => 'Linh thú đã luyện tập tại ' . $zone['name'] . ' và nhận được ' . $expGain . ' EXP!'
        ]);
    }

    public function getShopItems()
    {
        $data = Cache::remember('game:pet:shop', 300, function () {
            $consumables = DB::connection('mysql3')->table('gc_pet_items')->get()->map(function($item) {
                $item->category = 'item';
                return $item;
            });
            $equipment = DB::connection('mysql3')->table('gc_pet_equipment')->get()->map(function($item) {
                $item->category = 'equipment';
                return $item;
            });
            return ['items' => $consumables, 'equipment' => $equipment];
        });

        return response()->json(['status' => true, 'data' => $data]);
    }

    public function buyItem(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $itemId = $request->input('item_id');
        $type = $request->input('type', 'item'); // 'item' or 'equipment'
        $quantity = (int)$request->input('quantity', 1);
        if ($quantity < 1) $quantity = 1;

        if ($type == 'equipment') {
            $item = DB::connection('mysql3')->table('gc_pet_equipment')->where('id', $itemId)->first();
            if (!$item) return response()->json(['status' => false, 'message' => 'Trang bị không tồn tại']);
            
            $totalCost = $item->price_xu * $quantity;
            if ($user->xu < $totalCost) {
                return response()->json(['status' => false, 'message' => 'Bạn không đủ Xu để mua trang bị này']);
            }

            DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->decrement('xu', $totalCost);
            
            for ($i = 0; $i < $quantity; $i++) {
                DB::connection('mysql3')->table('gc_user_equipment')->insert([
                    'user_id' => $user->id,
                    'equip_id' => $itemId,
                    'owner_id' => 0,
                    'owner_type' => 'inventory',
                    'created_at' => now()
                ]);
            }

            return response()->json(['status' => true, 'message' => 'Đã mua ' . ($quantity > 1 ? $quantity . ' ' : '') . $item->name . ' thành công!']);
        } else {
            $item = DB::connection('mysql3')->table('gc_pet_items')->where('id', $itemId)->first();
            if (!$item) return response()->json(['status' => false, 'message' => 'Vật phẩm không tồn tại']);

            $totalCost = $item->price_xu * $quantity;
            if ($user->xu < $totalCost) {
                return response()->json(['status' => false, 'message' => 'Bạn không đủ Xu để mua vật phẩm này']);
            }

            DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->decrement('xu', $totalCost);

            $existingRecord = DB::connection('mysql3')->table('gc_user_pet_items')
                ->where('user_id', $user->id)
                ->where('item_id', $itemId)
                ->first();

            if ($existingRecord) {
                DB::connection('mysql3')->table('gc_user_pet_items')
                    ->where('id', $existingRecord->id)
                    ->increment('quantity', $quantity);
            } else {
                DB::connection('mysql3')->table('gc_user_pet_items')->insert([
                    'user_id' => $user->id,
                    'item_id' => $itemId,
                    'quantity' => $quantity
                ]);
            }

            return response()->json(['status' => true, 'message' => 'Đã mua ' . ($quantity > 1 ? $quantity . ' ' : '') . $item->name . ' thành công!']);
        }
    }

    public function sellItem(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $itemId = $request->input('item_id'); // If equipment, this is the gc_user_equipment.id or gc_pet_equipment.id based on implementation
        // Actually, the frontend sends user_equip_id for equipItem, but here it depends on what was passed.
        // Let's assume itemId is the record ID for the specific instance to be sold.
        $type = $request->input('type', 'item');
        $quantity = (int)$request->input('quantity', 1);

        if ($type == 'equipment') {
            // For equipment, $itemId is treated as gc_user_equipment table ID
            $userEquip = DB::connection('mysql3')->table('gc_user_equipment as ue')
                ->join('gc_pet_equipment as pe', 'ue.equip_id', '=', 'pe.id')
                ->where('ue.id', $itemId)
                ->where('ue.user_id', $user->id)
                ->where('ue.owner_id', 0) // Only sell unequipped
                ->select('ue.*', 'pe.price_xu', 'pe.name')
                ->first();

            if (!$userEquip) return response()->json(['status' => false, 'message' => 'Trang bị không tìm thấy hoặc đang được mặc']);

            $sellPrice = floor($userEquip->price_xu * 0.5); // Sell for 50% price
            
            DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->increment('xu', $sellPrice);
            DB::connection('mysql3')->table('gc_user_equipment')->where('id', $itemId)->delete();

            return response()->json(['status' => true, 'message' => 'Đã bán ' . $userEquip->name . ' và nhận được ' . $sellPrice . ' Xu']);
        } else {
            // For consumables, $itemId is gc_pet_items.id
            $userItem = DB::connection('mysql3')->table('gc_user_pet_items as upi')
                ->join('gc_pet_items as pi', 'upi.item_id', '=', 'pi.id')
                ->where('upi.item_id', $itemId)
                ->where('upi.user_id', $user->id)
                ->select('upi.*', 'pi.price_xu', 'pi.name')
                ->first();

            if (!$userItem || $userItem->quantity < $quantity) {
                return response()->json(['status' => false, 'message' => 'Bạn không đủ vật phẩm này để bán']);
            }

            $sellPrice = floor($userItem->price_xu * 0.5) * $quantity;
            
            DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->increment('xu', $sellPrice);
            
            if ($userItem->quantity == $quantity) {
                DB::connection('mysql3')->table('gc_user_pet_items')->where('id', $userItem->id)->delete();
            } else {
                DB::connection('mysql3')->table('gc_user_pet_items')->where('id', $userItem->id)->decrement('quantity', $quantity);
            }

            return response()->json(['status' => true, 'message' => 'Đã bán ' . $quantity . ' ' . $userItem->name . ' và nhận được ' . $sellPrice . ' Xu']);
        }
    }

    public function getDailyStats(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $today = date('Y-m-d');
        $stats = DB::connection('mysql3')->table('gc_user_daily_train')->where('user_id', $user->id)->first();

        $countToday = 0;
        if ($stats && $stats->last_train_date == $today) {
            $countToday = $stats->count;
        }

        $freeLimit = 10;
        $remainingFree = max(0, $freeLimit - $countToday);

        // Also get inventory
        $inventory = DB::connection('mysql3')->table('gc_user_pet_items as upi')
            ->join('gc_pet_items as pi', 'upi.item_id', '=', 'pi.id')
            ->where('upi.user_id', $user->id)
            ->select('upi.*', 'pi.name', 'pi.description', 'pi.image_url', 'pi.border', 'pi.exp_gain')
            ->get();

        return response()->json([
            'status' => true, 
            'remaining_free' => $remainingFree,
            'count_today' => $countToday,
            'inventory' => $inventory,
            'xu' => $user->xu
        ]);
    }

    public function getHero(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $hero = DB::connection('mysql3')->table('gc_user_heroes')->where('user_id', $user->id)->first();
        if (!$hero) {
            // Create default hero
            DB::connection('mysql3')->table('gc_user_heroes')->insert([
                'user_id' => $user->id,
                'name' => $user->display_name ?? 'Nhân vật chính',
                'level' => 1,
                'hp' => 500,
                'atk' => 50,
                'def' => 30,
                'skill_name' => 'Chưởng phong',
                'skill_desc' => 'Tấn công gây sát thương toàn đội đối phương.'
            ]);
            $hero = DB::connection('mysql3')->table('gc_user_heroes')->where('user_id', $user->id)->first();
        }

        // Use global user border if hero doesn't have one
        if ($hero && (!isset($hero->border) || $hero->border == 0)) {
            $hero->border = $user->border ?? 0;
        }

        $hero->equipment = $this->getEquips($user->id, -1, 'hero');

        return response()->json(['status' => true, 'data' => $hero]);
    }

    private function getEquips($userId, $ownerId, $ownerType)
    {
        return DB::connection('mysql3')->table('gc_user_equipment as ue')
            ->join('gc_pet_equipment as pe', 'ue.equip_id', '=', 'pe.id')
            ->where('ue.user_id', $userId)
            ->where('ue.owner_id', $ownerId)
            ->where('ue.owner_type', $ownerType)
            ->select('ue.*', 'pe.name', 'pe.type', 'pe.atk_bonus', 'pe.def_bonus', 'pe.hp_bonus', 'pe.image_url', 'pe.border')
            ->get();
    }

    public function updateHero(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $updates = [];
        if ($request->has('name')) $updates['name'] = $request->input('name');
        if ($request->has('gender')) $updates['gender'] = $request->input('gender');
        if ($request->has('image_url')) $updates['image_url'] = $request->input('image_url');

        if (!empty($updates)) {
            DB::connection('mysql3')->table('gc_user_heroes')
                ->where('user_id', $user->id)
                ->update($updates);
        }

        return response()->json(['status' => true, 'message' => 'Cập nhật nhân vật thành công']);
    }

    public function getEquipmentInventory(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $inventory = DB::connection('mysql3')->table('gc_user_equipment as ue')
            ->join('gc_pet_equipment as pe', 'ue.equip_id', '=', 'pe.id')
            ->where('ue.user_id', $user->id)
            ->select('ue.*', 'pe.name', 'pe.type', 'pe.atk_bonus', 'pe.def_bonus', 'pe.hp_bonus', 'pe.image_url', 'pe.border')
            ->get();

        return response()->json(['status' => true, 'data' => $inventory]);
    }

    public function equipItem(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $userEquipId = $request->input('user_equip_id');
        $targetId = $request->input('target_id'); // pet_id or -1 for hero
        $targetType = $request->input('target_type'); // pet, hero, inventory

        DB::connection('mysql3')->table('gc_user_equipment')
            ->where('id', $userEquipId)
            ->where('user_id', $user->id)
            ->update([
                'owner_id' => ($targetType == 'inventory') ? 0 : $targetId,
                'owner_type' => $targetType
            ]);

        return response()->json(['status' => true, 'message' => 'Thao tác trang bị thành công']);
    }

    public function upgradePet(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $petId = $request->input('pet_id');
        $pet = DB::connection('mysql3')->table('gc_user_pets as up')
            ->join('gc_pet_species as ps', 'up.species_id', '=', 'ps.id')
            ->where('up.id', $petId)
            ->where('up.user_id', $user->id)
            ->select('up.*', 'ps.name as species_name')
            ->first();

        if (!$pet) return response()->json(['status' => false, 'message' => 'Linh thú không tìm thấy']);

        $currentStars = $pet->stars ?? 0;
        if ($currentStars >= 12) return response()->json(['status' => false, 'message' => 'Linh thú đã đạt cấp độ tối đa (12 sao)']);

        $reqMap = [
            0 => 2, // 0 -> 1 star: need 2 more (total 3)
            1 => 4, // 1 -> 2 stars: need 4 more (total 5)
            2 => 9, // 2 -> 3 stars: need 9 more (total 10)
        ];
        
        // For stars 3-12, assume same as 3 stars requirement (10 total, so 9 more)
        $requiredCount = $reqMap[$currentStars] ?? 9;

        $duplicates = DB::connection('mysql3')->table('gc_user_pets')
            ->where('user_id', $user->id)
            ->where('species_id', $pet->species_id)
            ->where('id', '!=', $petId)
            ->limit($requiredCount)
            ->get();

        if ($duplicates->count() < $requiredCount) {
            $totalNeeded = $requiredCount + 1;
            return response()->json(['status' => false, 'message' => "Bạn cần tổng cộng $totalNeeded con {$pet->species_name} để nâng lên " . ($currentStars + 1) . " sao (Hiện có: " . ($duplicates->count() + 1) . ")"]);
        }

        // Consume duplicates
        $duplicateIds = $duplicates->pluck('id')->toArray();
        DB::connection('mysql3')->table('gc_user_pets')->whereIn('id', $duplicateIds)->delete();

        // Increment stars and boost stats
        $newStars = $currentStars + 1;
        $boostMult = 1.0 + ($newStars * 0.2); // 20% boost per star
        
        DB::connection('mysql3')->table('gc_user_pets')->where('id', $petId)->update([
            'stars' => $newStars,
            'atk' => round($pet->atk * 1.2),
            'def' => round($pet->def * 1.2),
            'current_hp' => round($pet->current_hp * 1.2),
        ]);

        return response()->json([
            'status' => true, 
            'message' => "Nâng cấp thành công! {$pet->species_name} đã đạt $newStars sao!",
            'new_stars' => $newStars
        ]);
    }

    public function getFormation(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $formation = DB::connection('mysql3')->table('gc_user_formation')->where('user_id', $user->id)->get();
        return response()->json(['status' => true, 'data' => $formation]);
    }

    public function updateFormation(Request $request)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        $slots = $request->input('slots'); // Array of {target_id, target_type, position_index}

        DB::connection('mysql3')->table('gc_user_formation')->where('user_id', $user->id)->delete();

        foreach ($slots as $slot) {
            DB::connection('mysql3')->table('gc_user_formation')->insert([
                'user_id' => $user->id,
                'target_id' => $slot['target_id'],
                'target_type' => $slot['target_type'],
                'position_index' => $slot['position_index']
            ]);
        }

        return response()->json(['status' => true, 'message' => 'Cập nhật giàn trận thành công']);
    }

    private function feedPetSilent($id, $expGain)
    {
        $pet = DB::connection('mysql3')->table('gc_user_pets')->where('id', $id)->first();
        if (!$pet) return;

        $newExp = $pet->exp + $expGain;
        $newLevel = $pet->level;
        $newAtk = $pet->atk;
        $newDef = $pet->def;
        $newHp = $pet->current_hp;

        if ($newExp >= ($pet->level * 100)) {
            $newLevel++;
            $newExp = 0;
            $newAtk += rand(2, 5);
            $newDef += rand(1, 3);
            $newHp += rand(10, 20);
        }

        DB::connection('mysql3')->table('gc_user_pets')->where('id', $id)->update([
            'exp' => $newExp,
            'level' => $newLevel,
            'atk' => $newAtk,
            'def' => $newDef,
            'current_hp' => $newHp
        ]);
    }

    public function getDungeons()
    {
        $dungeons = Cache::remember('game:pet:dungeons', 600, function () {
            return DB::connection('mysql3')->table('gc_pet_dungeons')->get();
        });
        return response()->json(['status' => true, 'data' => $dungeons]);
    }

    public function enterDungeon(Request $request, $id)
    {
        $user = $this->checkAuth($request);
        if (!$user) return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);

        // Self-heal: Ensure gc_monsters table exists and has data
        try {
            if (!Schema::connection('mysql3')->hasTable('gc_monsters')) {
                Schema::connection('mysql3')->create('gc_monsters', function ($table) {
                    $table->id();
                    $table->string('name');
                    $table->string('image_url');
                    $table->integer('base_hp')->default(100);
                    $table->integer('base_atk')->default(10);
                    $table->integer('base_def')->default(10);
                    $table->timestamps();
                });
                
                DB::connection('mysql3')->table('gc_monsters')->insert([
                    ['name' => 'Nhện Rừng', 'image_url' => 'https://api.doctruyenmienphi.net/monster/nhen.webp', 'base_hp' => 100, 'base_atk' => 15, 'base_def' => 10],
                    ['name' => 'Dơi Quỷ', 'image_url' => 'https://api.doctruyenmienphi.net/monster/doi.webp', 'base_hp' => 80, 'base_atk' => 20, 'base_def' => 5],
                    ['name' => 'Sói Xám', 'image_url' => 'https://api.doctruyenmienphi.net/monster/soi.webp', 'base_hp' => 150, 'base_atk' => 18, 'base_def' => 12],
                    ['name' => 'Xương Khô', 'image_url' => 'https://api.doctruyenmienphi.net/monster/xuong.webp', 'base_hp' => 120, 'base_atk' => 25, 'base_def' => 8],
                ]);
            }
        } catch (\Exception $e) {}

        $dungeonId = $request->input('dungeon_id');
        $dungeon = DB::connection('mysql3')->table('gc_pet_dungeons')->where('id', $dungeonId)->first();
        if (!$dungeon) return response()->json(['status' => false, 'message' => 'Phó bản không tồn tại']);

        $pet = DB::connection('mysql3')->table('gc_user_pets')->where('id', $id)->where('user_id', $user->id)->first();
        if (!$pet) return response()->json(['status' => false, 'message' => 'Linh thú không tìm thấy']);

        if ($pet->level < $dungeon->min_level) {
            return response()->json(['status' => false, 'message' => 'Linh thú chưa đủ cấp ' . $dungeon->min_level . ' để vào ' . $dungeon->name]);
        }

        $playerTeam = $this->calculateTeamStats($user->id);
        
        // Fetch 2 random monsters for positions 3 and 5 with error protection
        try {
            $randomMonsters = DB::connection('mysql3')->table('gc_monsters')->inRandomOrder()->limit(2)->get();
            if (!$randomMonsters || $randomMonsters->count() < 2) {
                throw new \Exception("Not enough monsters");
            }
        } catch (\Exception $e) {
            // Robust fallback if table query fails or table is empty
            $randomMonsters = collect([
                (object)['id' => 9991, 'name' => 'Nhện Rừng', 'image_url' => 'https://api.doctruyenmienphi.net/monster/nhen.webp'],
                (object)['id' => 9993, 'name' => 'Nhện Rừng', 'image_url' => 'https://api.doctruyenmienphi.net/monster/nhen.webp']
            ]);
        }

        // Battle Simulation
        $logs = [];
        $logs[] = "⚔️ BƯỚC VÀO PHÓ BẢN: " . $dungeon->name;
        $logs[] = "👹 Đối đầu với vệ binh phó bản...";

        $pAtk = $playerTeam['total_atk'] ?? 0;
        $pHp = $playerTeam['total_hp'] ?? 0;
        $pDef = $playerTeam['total_def'] ?? 0;

        $oAtk = $dungeon->atk_opponent;
        $oHp = $dungeon->hp_opponent;
        $oDef = $dungeon->def_opponent;

        $pCurrentHp = $pHp;
        $oCurrentHp = $oHp;
        $round = 1;
        $winner = null;

        while ($round <= 20 && $pCurrentHp > 0 && $oCurrentHp > 0) {
            $logs[] = "Hiệp $round: Bạn gây " . max(5, $pAtk - $oDef) . " sát thương. Địch phản công gây " . max(5, $oAtk - $pDef) . " sát thương.";
            $oCurrentHp -= max(5, $pAtk - $oDef);
            if ($oCurrentHp <= 0) { $winner = 'player'; break; }
            $pCurrentHp -= max(5, $oAtk - $pDef);
            if ($pCurrentHp <= 0) { $winner = 'opponent'; break; }
            $round++;
        }

        if (!$winner) $winner = $pCurrentHp > $oCurrentHp ? 'player' : 'opponent';

        $rewardXu = 0;
        $rewardExp = 0;
        if ($winner == 'player') {
            $rewardXu = $dungeon->reward_xu;
            $rewardExp = $dungeon->reward_exp;
            DB::connection('mysql3')->table('gc_users')->where('id', $user->id)->increment('xu', $rewardXu);
            
            // Level up both Hero and Pet
            $this->feedPetSilent($id, $rewardExp);
            $this->levelUpHeroSilent($user->id, $rewardExp);
            
            $logs[] = "🏆 CHIẾN THẮNG! Nhận được $rewardXu Xu và $rewardExp EXP cho toàn đội.";
        } else {
            $logs[] = "💀 THẤT BẠI! Hãy cường hóa trang bị và thử lại.";
        }

        // Opponent Units Construction
        $oppUnits = [
            [
                'type' => 'monster', 
                'id' => $randomMonsters[0]->id, 
                'name' => $randomMonsters[0]->name, 
                'image_url' => $randomMonsters[0]->image_url, 
                'hp' => round($dungeon->hp_opponent * 0.3), 
                'atk' => round($dungeon->atk_opponent * 0.2), 
                'def' => round($dungeon->def_opponent * 0.2), 
                'pos' => 3
            ],
            [
                'type' => 'pet', 
                'id' => 9992, 
                'name' => 'BOSS: ' . $dungeon->name, 
                'image_url' => $dungeon->image_url, 
                'hp' => $dungeon->hp_opponent, 
                'atk' => $dungeon->atk_opponent, 
                'def' => $dungeon->def_opponent, 
                'pos' => 4
            ],
            [
                'type' => 'monster', 
                'id' => $randomMonsters[1]->id, 
                'name' => $randomMonsters[1]->name, 
                'image_url' => $randomMonsters[1]->image_url, 
                'hp' => round($dungeon->hp_opponent * 0.3), 
                'atk' => round($dungeon->atk_opponent * 0.2), 
                'def' => round($dungeon->def_opponent * 0.2), 
                'pos' => 5
            ],
        ];

        return response()->json([
            'status' => true,
            'result' => ($winner == 'player' ? 'THẮNG' : 'BẠI'),
            'log' => implode("\n", $logs),
            'reward_xu' => $rewardXu,
            'reward_exp' => $rewardExp,
            'player_units' => $playerTeam['units'],
            'opponent_units' => $oppUnits
        ]);
    }

    private function levelUpHeroSilent($userId, $expGain)
    {
        $hero = DB::connection('mysql3')->table('gc_user_heroes')->where('user_id', $userId)->first();
        if (!$hero) return;

        $newExp = ($hero->exp ?? 0) + $expGain;
        $newLevel = $hero->level;
        $atk = $hero->atk;
        $def = $hero->def;
        $hp = $hero->hp;

        // Formula: level * 100 is required for next level
        while ($newExp >= ($newLevel * 100)) {
            $newExp -= ($newLevel * 100);
            $newLevel++;
            $atk += rand(5, 10);
            $def += rand(3, 8);
            $hp += rand(50, 100);
        }

        DB::connection('mysql3')->table('gc_user_heroes')->where('user_id', $userId)->update([
            'level' => $newLevel,
            'exp' => $newExp,
            'hp' => $hp,
            'atk' => $atk,
            'def' => $def,
        ]);
    }

    private function calculateTeamStats($userId)
    {
        $formation = DB::connection('mysql3')->table('gc_user_formation')
            ->where('user_id', $userId)
            ->orderBy('position_index')
            ->get();

        $units = [];
        $totalAtk = 0;
        $totalDef = 0;
        $totalHp = 0;

        foreach ($formation as $slot) {
            $unitData = null;
            if ($slot->target_type == 'hero') {
                $unitData = DB::connection('mysql3')->table('gc_user_heroes')->where('user_id', $userId)->first();
                if ($unitData) {
                    $atk = $unitData->atk;
                    $def = $unitData->def;
                    $hp = $unitData->hp;

                    // Add equipment bonuses
                    $equips = DB::connection('mysql3')->table('gc_user_equipment as ue')
                        ->join('gc_pet_equipment as pe', 'ue.equip_id', '=', 'pe.id')
                        ->where('ue.user_id', $userId)
                        ->where('ue.owner_type', 'hero')
                        ->get();
                    
                    foreach ($equips as $e) {
                        $atk += $e->atk_bonus;
                        $def += $e->def_bonus;
                        $hp += $e->hp_bonus;
                    }

                    $units[] = [
                        'type' => 'hero',
                        'id' => $unitData->id,
                        'name' => $unitData->name,
                        'image_url' => $unitData->image_url,
                        'hp' => $hp,
                        'atk' => $atk,
                        'def' => $def,
                        'pos' => $slot->position_index
                    ];
                    $totalAtk += $atk; $totalDef += $def; $totalHp += $hp;
                }
            } else {
                $unitData = DB::connection('mysql3')->table('gc_user_pets as up')
                    ->join('gc_pet_species as ps', 'up.species_id', '=', 'ps.id')
                    ->where('up.id', $slot->target_id)
                    ->select('up.*', 'ps.image_url')
                    ->first();
                
                if ($unitData) {
                    $atk = $unitData->atk;
                    $def = $unitData->def;
                    $hp = $unitData->current_hp;

                    // Add equipment bonuses
                    $equips = DB::connection('mysql3')->table('gc_user_equipment as ue')
                        ->join('gc_pet_equipment as pe', 'ue.equip_id', '=', 'pe.id')
                        ->where('ue.user_id', $userId)
                        ->where('ue.owner_type', 'pet')
                        ->where('ue.owner_id', $unitData->id)
                        ->get();
                    
                    foreach ($equips as $e) {
                        $atk += $e->atk_bonus;
                        $def += $e->def_bonus;
                        $hp += $e->hp_bonus;
                    }

                    $units[] = [
                        'type' => 'pet',
                        'id' => $unitData->id,
                        'name' => $unitData->nickname,
                        'image_url' => $unitData->image_url,
                        'hp' => $hp,
                        'atk' => $atk,
                        'def' => $def,
                        'pos' => $slot->position_index
                    ];
                    $totalAtk += $atk; $totalDef += $def; $totalHp += $hp;
                }
            }
        }

        return [
            'units' => $units,
            'total_atk' => $totalAtk,
            'total_def' => $totalDef,
            'total_hp' => $totalHp
        ];
    }
}
