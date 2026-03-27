<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Models\AppUser;

class ApiController extends Controller
{
    public function appVersion()
    {
        return DB::connection('mysql3')->table('gc_version')->get();
    }

    public function link()
    {
        return DB::connection('mysql3')->table('gc_link')->orderBy('id', 'asc')->get();
    }

    public function notifications(Request $request)
    {
        $last_id = $request->input('last_id');
        $query = DB::connection('mysql3')->table('gc_notifications');
        if ($last_id) $query->where('id', '>', $last_id);
        return $query->orderBy('id', 'desc')->limit(20)->get();
    }

    public function rankUsers(Request $request)
    {
        $type = $request->input('type') ?? 'level';
        return DB::connection('mysql3')
            ->table('gc_users')
            ->leftJoin('gc_cultivation_levels', 'gc_cultivation_levels.level_order', '=', 'gc_users.level')
            ->select(
                'gc_users.id',
                'gc_users.display_name',
                DB::raw("CONCAT('" . env('APP_IMAGE') . "', gc_users.avatar) as avatar"),
                'gc_users.level',
                'gc_users.xu',
                'gc_users.point',
                'gc_users.tem',
                'gc_users.exp',
                DB::raw("COALESCE(gc_cultivation_levels.name, (SELECT name FROM gc_cultivation_levels ORDER BY level_order DESC LIMIT 1)) as cultivation")
            )
            ->orderBy('gc_users.' . $type, 'desc')
            ->limit(10)
            ->get();
    }

    public function ratePost(Request $request)
    {
        $user_id = (int)$request->input('user_id', 0);
        $novel_id = (int)$request->input('novel_id');
        $rating = max(1, min(5, (float)$request->input('rating')));

        DB::connection('mysql3')->table('gc_ratings')->updateOrInsert(
            ['user_id' => $user_id, 'novel_id' => $novel_id],
            ['rating' => $rating, 'created_at' => now()]
        );

        $avg = DB::connection('mysql3')->table('gc_ratings')->where('novel_id', $novel_id)->avg('rating');
        DB::connection('mysql3')->table('gc_novels')->where('id', $novel_id)->update(['rate' => round($avg, 1)]);

        return ['status' => true, 'rate' => $avg];
    }

    public function rateGet($novel_id)
    {
        $avg = DB::connection('mysql3')->table('gc_ratings')->where('novel_id', $novel_id)->avg('rating');
        return ['rate' => round($avg, 1)];
    }

    public function report(Request $request)
    {
        DB::connection('mysql3')->table('gc_reports')->insert([
            'user_id' => $request->input('user_id'),
            'novel_id' => $request->input('novel_id'),
            'chapter_id' => $request->input('chapter_id'),
            'type' => $request->input('type'),
            'message' => $request->input('message'),
            'created_at' => now()
        ]);
        return response()->json(['status' => true, 'message' => 'Cảm ơn bạn đã báo lỗi']);
    }

    public function referral(Request $request)
    {
        $user_id = $request->input('user_id');
        $code = $request->input('code');

        $user = DB::connection('mysql3')->table('gc_users')->where('id', $user_id)->first();
        if (!$user) return ['status' => false, 'message' => 'User không tồn tại'];
        if ($user->referred_by) return ['status' => false, 'message' => 'Bạn đã nhập mã mời rồi không thể nhập thêm'];

        $ref = DB::connection('mysql3')->table('gc_users')->where('referral', $code)->first();
        if (!$ref) return ['status' => false, 'message' => 'Mã referral không tồn tại'];
        if ($ref->id == $user_id) return ['status' => false, 'message' => 'Không thể nhập mã của chính mình'];

        DB::connection('mysql3')->table('gc_users')->where('id', $user_id)->update(['referred_by' => $ref->id, 'xu' => DB::raw('xu + 50')]);
        DB::connection('mysql3')->table('gc_users')->where('id', $ref->id)->increment('xu', 50);

        return ['status' => true, 'message' => 'Nhập mã thành công, bạn nhận 50 xu'];
    }

    public function commentPost(Request $request)
    {
        $content = trim((string)$request->input('content'));
        if (empty($content)) return response()->json(['status' => false, 'message' => 'Nội dung bình luận không được để trống']);

        DB::connection('mysql3')->table('gc_comments')->insert([
            'user_id' => (int)$request->input('user_id'),
            'novel_id' => (int)$request->input('novel_id'),
            'chapter_id' => (int)$request->input('chapter_id'),
            'parent_id' => (int)$request->input('parent_id', 0),
            'content' => $content,
            'created_at' => now()
        ]);
        return response()->json(['status' => true, 'message' => 'Đã gửi bình luận']);
    }

    public function commentsGet($novel_id)
    {
        return DB::connection('mysql3')
            ->table('gc_comments')
            ->join('gc_users', 'gc_users.id', '=', 'gc_comments.user_id')
            ->select('gc_comments.id', 'gc_users.display_name', DB::raw("CONCAT('" . env('APP_IMAGE') . "', avatar) as avatar"), 'gc_comments.content', 'gc_comments.created_at', DB::raw('(SELECT count(*) FROM gc_comments AS replies WHERE replies.parent_id = gc_comments.id) as reply_count'))
            ->where('gc_comments.novel_id', $novel_id)
            ->where('gc_comments.parent_id', 0)
            ->orderBy('gc_comments.id', 'desc')
            ->limit(50)
            ->get();
    }

    public function replyGet($id)
    {
        return DB::connection('mysql3')
            ->table('gc_comments')
            ->join('gc_users', 'gc_users.id', '=', 'gc_comments.user_id')
            ->select('gc_users.display_name', DB::raw("CONCAT('" . env('APP_IMAGE') . "', gc_users.avatar) as avatar"), 'gc_comments.content', 'gc_comments.created_at')
            ->where('gc_comments.parent_id', $id)
            ->get();
    }

    public function info($id)
    {
        return DB::connection('mysql3')
            ->table('gc_novels')
            ->select('gc_novels.*', DB::raw('(select count(*) from gc_chapters where gc_chapters.novels = gc_novels.id) as chapters'))
            ->where('id', $id)->get();
    }

    public function genre($id)
    {
        return DB::connection('mysql3')
            ->table('gc_novel_genres')
            ->join('gc_genres', 'gc_genres.id', '=', 'gc_novel_genres.genre_id')
            ->select('gc_genres.name')
            ->where('gc_novel_genres.novel_id', $id)
            ->orderBy('gc_novel_genres.genre_id', 'asc')
            ->get();
    }

    public function novels()
    {
        return DB::connection('mysql3')
            ->table('gc_novels')
            ->select('gc_novels.*', DB::raw('(select count(*) from gc_chapters where gc_chapters.novels = gc_novels.id) as chapters'))
            ->orderBy('gc_novels.id', 'asc')
            ->get();
    }

    public function slider()
    {
        return DB::connection('mysql3')
            ->table('gc_novels')
            ->select('id', 'title', 'cover', 'img', 'description', 'content')
            ->orderBy('id', 'desc')->limit(5)->get();
    }

    public function news()
    {
        return DB::connection('mysql3')
            ->table('gc_novels')
            ->select('gc_novels.*', DB::raw('(select count(*) from gc_chapters where gc_chapters.novels = gc_novels.id) as chapters'))
            ->orderBy('id', 'desc')->limit(5)->get();
    }

    public function chapters($id)
    {
        return DB::connection('mysql3')->table('gc_chapters')
            ->select('id', 'title', 'content')
            ->where('novels', $id)
            ->orderBy('id', 'desc')->get();
    }

    public function historyPost(Request $request)
    {
        $user_id = $request->input('user_id');
        $novel_id = $request->input('novel_id');
        $chapter_id = $request->input('chapter_id');

        DB::connection('mysql3')->table('gc_history')->updateOrInsert(
            ['user_id' => $user_id, 'novel_id' => $novel_id],
            ['chapter_id' => $chapter_id, 'created_at' => now()]
        );

        DB::connection('mysql3')->table('gc_novels')->where('id', $novel_id)->increment('view');
        return response()->json(['status' => true, 'message' => 'Đã lưu lịch sử đọc']);
    }

    public function historyRemove(Request $request)
    {
        DB::connection('mysql3')->table('gc_history')->where('user_id', $request->input('user_id'))->where('novel_id', $request->input('novel_id'))->delete();
        return ['status' => true, 'message' => 'Xóa lịch sử thành công!'];
    }

    public function historyGet($user_id)
    {
        return DB::connection('mysql3')
            ->table('gc_history')
            ->join('gc_novels', 'gc_novels.id', '=', 'gc_history.novel_id')
            ->join('gc_chapters', 'gc_chapters.id', '=', 'gc_history.chapter_id')
            ->select('gc_novels.id', 'gc_novels.title', 'gc_chapters.id as chapter_id', 'gc_chapters.title as chapter_title', 'gc_history.created_at')
            ->where('gc_history.user_id', $user_id)
            ->orderBy('gc_history.created_at', 'desc')->limit(20)->get();
    }

    public function search(Request $request)
    {
        $keyword = trim((string)$request->input('keyword'));
        return DB::connection('mysql3')
            ->table('gc_novels')
            ->select('gc_novels.*', DB::raw('(select count(*) from gc_chapters where gc_chapters.novels = gc_novels.id) as chapters'))
            ->where('title', 'like', '%' . $keyword . '%')
            ->limit(50)->get();
    }

    public function register(Request $request)
    {
        $username = $request->input('username');
        if (DB::connection('mysql3')->table('gc_users')->where('username', $username)->exists()) {
            return response()->json(['status' => false, 'message' => 'Tài khoản đã tồn tại']);
        }

        $id = DB::connection('mysql3')->table('gc_users')->insertGetId([
            'username' => $username,
            'display_name' => $request->input('display_name'),
            'avatar' => '/avatars/avatar.svg',
            'email' => $request->input('email'),
            'password' => Hash::make($request->input('password')),
            'referral' => strtoupper(substr(md5($username), 1, 7)),
            'level' => 1,
            'exp' => 0
        ]);
        return response()->json(['status' => true, 'user_id' => $id, 'message' => 'Đăng ký thành công!']);
    }

    public function requestOtp(Request $request)
    {
        $username = $request->input('username');
        $email = $request->input('email');

        if (!$username || !$email) {
            return response()->json(['status' => false, 'message' => 'Vui lòng nhập đầy đủ Tên đăng nhập và Email']);
        }

        $user = DB::connection('mysql3')->table('gc_users')
            ->where('username', $username)
            ->where('email', $email)
            ->first();

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Tên đăng nhập hoặc Email không chính xác!']);
        }

        // Generate 6-digit OTP
        $otp = rand(100000, 999999);
        $expiresAt = now()->addMinutes(10);

        DB::connection('mysql3')->table('gc_users')
            ->where('id', $user->id)
            ->update([
                'otp_code' => $otp,
                'otp_expires_at' => $expiresAt
            ]);

        // Send Email with OTP
        try {
            Mail::send('emails.reset_otp', ['username' => $username, 'otp' => $otp], function ($message) use ($email) {
                $message->to($email)->subject('[Truyện 247] Mã xác thực khôi phục mật khẩu');
            });
            return response()->json(['status' => true, 'message' => 'Mã xác thực đã được gửi tới Email của bạn!']);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false, 
                'message' => 'Không thể gửi email lúc này. Vui lòng thử lại sau.'
            ]);
        }
    }

    public function verifyOtpAndReset(Request $request)
    {
        $username = $request->input('username');
        $otp = $request->input('otp');
        $new_password = $request->input('new_password');

        if (!$username || !$otp || !$new_password) {
            return response()->json(['status' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin']);
        }

        $user = DB::connection('mysql3')->table('gc_users')
            ->where('username', $username)
            ->where('otp_code', $otp)
            ->first();

        if (!$user) {
            return response()->json(['status' => false, 'message' => 'Mã xác thực không chính xác!']);
        }

        if (now()->gt($user->otp_expires_at)) {
            return response()->json(['status' => false, 'message' => 'Mã xác thực đã hết hạn! Vui lòng yêu cầu mã mới.']);
        }

        // OTP Valid - Update Password
        DB::connection('mysql3')->table('gc_users')
            ->where('id', $user->id)
            ->update([
                'password' => Hash::make($new_password),
                'otp_code' => null,
                'otp_expires_at' => null,
                'updated_at' => now()
            ]);

        return response()->json(['status' => true, 'message' => 'Đổi mật khẩu thành công! Bạn có thể đăng nhập ngay.']);
    }

    public function userUpdate(Request $request)
    {
        $data = $request->only(['display_name', 'email']);
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $name = time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('avatars'), $name);
            $data['avatar'] = '/avatars/' . $name;
        }
        DB::connection('mysql3')->table('gc_users')->where('id', $request->input('user_id'))->update($data);
        return ['status' => true, 'message' => 'Cập nhật thành công'];
    }

    public function favoriteAdd(Request $request)
    {
        $user_id = $request->input('user_id');
        $novel_id = $request->input('novel_id');
        if (DB::connection('mysql3')->table('gc_favorites')->where('user_id', $user_id)->where('novel_id', $novel_id)->exists()) {
            return ['status' => false, 'message' => 'Đã thêm rồi'];
        }
        DB::connection('mysql3')->table('gc_favorites')->insert(['user_id' => $user_id, 'novel_id' => $novel_id]);
        return ['status' => true, 'message' => 'Thêm thành công'];
    }

    public function favoriteRemove(Request $request)
    {
        DB::connection('mysql3')->table('gc_favorites')->where('user_id', $request->input('user_id'))->where('novel_id', $request->input('novel_id'))->delete();
        return ['status' => true, 'message' => 'Xóa thích thành công!'];
    }

    public function favoritesGet($user_id)
    {
        return DB::connection('mysql3')
            ->table('gc_favorites')
            ->join('gc_novels', 'gc_novels.id', '=', 'gc_favorites.novel_id')
            ->leftJoin('gc_chapters', 'gc_chapters.novels', '=', 'gc_novels.id')
            ->select('gc_novels.id', 'gc_novels.title', 'gc_novels.img', 'gc_novels.description', DB::raw('MAX(gc_chapters.id) as chapter_id'), DB::raw('MAX(gc_chapters.title) as chapter_title'), 'gc_favorites.created_at')
            ->where('gc_favorites.user_id', $user_id)
            ->groupBy('gc_novels.id', 'gc_novels.title', 'gc_novels.img', 'gc_novels.description', 'gc_favorites.created_at')
            ->orderBy('gc_favorites.created_at', 'desc')->limit(20)->get();
    }

    public function favoriteCheck(Request $request)
    {
        return ['favorite' => DB::connection('mysql3')->table('gc_favorites')->where('user_id', $request->input('user_id'))->where('novel_id', $request->input('novel_id'))->exists()];
    }

    public function mobileLogin(Request $request)
    {
        $user = AppUser::where('username', $request->input("username"))->first();
        if ($user && Hash::check($request->input("password"), $user->password)) {
            
            // Check ban status
            if ($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tài khoản của bạn đã bị khóa đến ' . $user->banned_until . ( $user->ban_reason ? '. Lý do: ' . $user->ban_reason : '' )
                ]);
            }

            return response()->json([
                'status' => true, 'message' => 'Login thành công',
                'token' => $user->createToken('mobile_app_token')->plainTextToken,
                'user_info' => $user
            ]);
        }
        return response()->json(['status' => false, 'message' => 'Sai tài khoản hoặc mật khẩu']);
    }

    public function checkToken(Request $request)
    {
        $tokenString = $request->bearerToken();
        if (!$tokenString) return response()->json(['status' => false, 'message' => 'Thiếu Token'], 401);
        $tokenRecord = DB::connection('mysql3')->table('gc_tokens')->where('token', hash('sha256', explode('|', $tokenString)[1] ?? $tokenString))->first();
        if (!$tokenRecord) return response()->json(['status' => false, 'message' => 'Token sai'], 401);
        
        $user = DB::connection('mysql3')->table('gc_users')->where('id', $tokenRecord->tokenable_id)->first();
        
        // Check ban status
        if ($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture()) {
            return response()->json([
                'status' => false,
                'message' => 'Tài khoản của bạn đã bị khóa đến ' . $user->banned_until
            ], 403);
        }

        return response()->json(['data' => [$user]]);
    }

    public function updateFcmToken(Request $request)
    {
        $user_id = $request->input('user_id');
        $token = $request->input('fcm_token');
        
        if (!$user_id || !$token) return ['status' => false, 'message' => 'Thiếu thông tin'];
        
        DB::connection('mysql3')->table('gc_users')->where('id', $user_id)->update(['fcm_token' => $token]);
        
        return ['status' => true, 'message' => 'Đã cập nhật FCM Token'];
    }

    public function adConfigs()
    {
        $configs = DB::connection('mysql3')->table('gc_ad_configs')->get();
        
        $banner = $configs->where('type', 'banner_url')->first()->value ?? 'https://api.doctruyenmienphi.net/assets/images/banner_app.webp';
        $patterns = $configs->where('type', 'blocked_pattern')->pluck('value')->toArray();
        
        return response()->json([
            'banner_url' => $banner,
            'blocked_patterns' => $patterns
        ]);
    }
}
