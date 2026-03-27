<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;

class AdminController extends Controller
{
    /**
     * Middleware check for admin authentication
     */
    private function checkAuth()
    {
        if (!request()->session()->has('devtool_user')) {
            return redirect('/admincp/login');
        }
        return null;
    }

    // --- Authentication ---

    public function loginForm()
    {
        if (session()->has('devtool_user')) {
            return redirect('/admincp');
        }
        return view('devlogin');
    }

    public function login(Request $request)
    {
        $username = $request->input('username');
        $password = $request->input('password');

        $user = DB::connection('mysql3')
            ->table('gc_users')
            ->where('username', $username)
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            $request->session()->put('devtool_user', [
                'id' => $user->id,
                'username' => $user->username,
                'display_name' => $user->display_name,
            ]);
            return redirect('/admincp');
        }

        return redirect('/admincp/login')
            ->with('error', 'Sai tài khoản hoặc mật khẩu')
            ->withInput(['username' => $username]);
    }

    public function logout(Request $request)
    {
        $request->session()->forget('devtool_user');
        return redirect('/admincp/login');
    }

    // --- Dashboard & Analytics ---

    public function dashboard(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;

        $routes = Cache::remember('admin_routes', 3600, function() {
            return collect(Route::getRoutes())->map(function ($route) {
                return [
                    'method' => $route->methods()[0],
                    'uri' => $route->uri(),
                    'action' => $route->getActionName()
                ];
            });
        });

        // Simplified dashboard for faster initial load
        return view('admin_analytics', [
            'routes' => $routes,
            'tab' => 'analytics'
        ]);
    }

    public function apiData(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;

        // Cache statistics for 5 minutes
        $topApi = Cache::remember('dashboard_top_api', 300, function() {
            return DB::connection('mysql3')->table('gc_api_logs')
                ->select('url', DB::connection('mysql3')->raw('count(*) as total'))
                ->groupBy('url')
                ->orderBy('total', 'desc')
                ->limit(10)
                ->get();
        });

        $topIp = Cache::remember('dashboard_top_ip', 300, function() {
            return DB::connection('mysql3')->table('gc_api_logs')
                ->select('ip', DB::connection('mysql3')->raw('count(*) as total'))
                ->groupBy('ip')
                ->orderBy('total', 'desc')
                ->limit(10)
                ->get();
        });

        // Real-time logs (don't cache)
        $logs = DB::connection('mysql3')->table('gc_api_logs')
            ->orderBy('id', 'desc')
            ->limit(30) // Reduced from 50 to 30
            ->get();

        $blocked = DB::connection('mysql3')->table('gc_block_ips')->get();

        return response()->json([
            'topApi' => $topApi,
            'topIp' => $topIp,
            'logs' => $logs,
            'blocked' => $blocked
        ]);
    }

    // --- Novel Management ---

    public function novelList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $novels = DB::connection('mysql3')->table('gc_novels')->orderBy('id', 'desc')->paginate(20);
        return view('admin_novels', ['tab' => 'novels', 'novels' => $novels]);
    }

    public function novelStore(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        $data = $request->only(['title', 'description', 'content', 'author', 'status', 'type']);
        $data['img'] = $request->input('img');
        $data['cover'] = $request->input('cover');
        $data['created_at'] = now();
        
        DB::connection('mysql3')->table('gc_novels')->insert($data);
        return redirect('/admincp/novels')->with('success', 'Đã thêm truyện mới thành công!');
    }

    public function novelDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $novels = DB::connection('mysql3')->table('gc_novels')->where('id', $id)->delete();
        $chapter = DB::connection('mysql3')->table('gc_chapters')->where('novels', $id)->delete();
        return redirect('/admincp/novels')->with('success', 'Đã xóa truyện thành công!');
    }

    // --- Chapter Management ---

    public function chapterList($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $novel = DB::connection('mysql3')->table('gc_novels')->where('id', $id)->first();
        $chapters = DB::connection('mysql3')->table('gc_chapters')->where('novels', $id)->orderBy('id', 'desc')->paginate(50);
        return view('admin_chapters', ['tab' => 'chapters', 'novel' => $novel, 'chapters' => $chapters]);
    }

    public function chapterStore(Request $request, $id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        DB::connection('mysql3')->table('gc_chapters')->insert([
            'novels' => $id,
            'title' => $request->input('title'),
            'content' => $request->input('content'),
            'created_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Đã thêm chương mới!');
    }

    public function chapterGet($id)
    {
        if ($this->checkAuth()) return response()->json(['error' => 'Unauthorized'], 401);
        $chapter = DB::connection('mysql3')->table('gc_chapters')->where('id', $id)->first();
        return response()->json($chapter);
    }

    public function chapterUpdate(Request $request, $id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        DB::connection('mysql3')->table('gc_chapters')->where('id', $id)->update([
            'title' => $request->input('title'),
            'content' => $request->input('content'),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Cập nhật chương thành công!');
    }

    public function chapterDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_chapters')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Đã xóa chương thành công!');
    }

    // --- Notification Management ---

    public function notificationList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $notifications = DB::connection('mysql3')->table('gc_notifications')->orderBy('id', 'desc')->paginate(20);
        return view('admin_notifications', ['tab' => 'notifications', 'notifications' => $notifications]);
    }

    public function notificationStore(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        DB::connection('mysql3')->table('gc_notifications')->insert([
            'title' => $request->input('title'),
            'content' => $request->input('content'),
            'novel_id' => 0,
            'created_at' => now()
        ]);
        return redirect('/admincp/notifications')->with('success', 'Đã gửi thông báo!');
    }

    public function notificationDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_notifications')->where('id', $id)->delete();
        return redirect('/admincp/notifications')->with('success', 'Đã xóa thông báo thành công!');
    }

    // --- Error Reports ---

    public function reportList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $reports = DB::connection('mysql3')->table('gc_reports')
            ->join('gc_novels', 'gc_novels.id', '=', 'gc_reports.novel_id')
            ->leftJoin('gc_users', 'gc_users.id', '=', 'gc_reports.user_id')
            ->select('gc_reports.*', 'gc_novels.title as novel_title', 'gc_users.display_name as user_name')
            ->orderBy('gc_reports.id', 'desc')
            ->paginate(20);
        return view('admin_reports', ['tab' => 'reports', 'reports' => $reports]);
    }

    public function reportFixed($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_reports')->where('id', $id)->update(['status' => 1]);
        return redirect('/admincp/reports')->with('success', 'Đã đánh dấu báo cáo là đã xử lý!');
    }

    public function reportDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_reports')->where('id', $id)->delete();
        return redirect('/admincp/reports')->with('success', 'Đã xóa báo cáo!');
    }

    // --- Member Management ---

    public function userList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $users = DB::connection('mysql3')->table('gc_users')->orderBy('id', 'desc')->paginate(20);
        return view('admin_users', ['tab' => 'users', 'users' => $users]);
    }

    public function banUser(Request $request, $id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        $duration = $request->input('duration');
        $reason = $request->input('reason');
        $bannedUntil = null;

        if ($duration == '7days') {
            $bannedUntil = now()->addDays(7);
        } elseif ($duration == 'permanent') {
            $bannedUntil = '2099-12-31 23:59:59';
        } elseif ($duration == 'custom') {
            $hours = (int)$request->input('custom_hours', 0);
            $bannedUntil = now()->addHours($hours);
        }

        DB::connection('mysql3')->table('gc_users')->where('id', $id)->update([
            'banned_until' => $bannedUntil,
            'ban_reason' => $reason
        ]);

        return redirect()->back()->with('success', 'Đã khóa tài khoản thành công!');
    }

    public function unbanUser($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        DB::connection('mysql3')->table('gc_users')->where('id', $id)->update([
            'banned_until' => null
        ]);

        return redirect()->back()->with('success', 'Đã mở khóa tài khoản thành công!');
    }

    public function quickBan($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        DB::connection('mysql3')->table('gc_users')->where('id', $id)->update([
            'banned_until' => now()->addDays(7),
            'ban_reason' => 'Vi phạm quy định bình luận'
        ]);

        return redirect()->back()->with('success', 'Đã khóa người dùng này 7 ngày!');
    }

    public function userStore(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        $data = [
            'username' => $request->input('username'),
            'password' => Hash::make($request->input('password')),
            'display_name' => $request->input('display_name'),
            'xu' => $request->input('xu', 0),
            'point' => $request->input('point', 0),
            'tem' => $request->input('tem', 0),
            'border' => $request->input('border', 0),
            'created_at' => now(),
        ];
        
        DB::connection('mysql3')->table('gc_users')->insert($data);
        return redirect('/admincp/users')->with('success', 'Đã thêm thành viên mới!');
    }

    public function userUpdate(Request $request, $id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        $data = [
            'display_name' => $request->input('display_name'),
            'xu' => $request->input('xu'),
            'point' => $request->input('point'),
            'tem' => $request->input('tem'),
            'border' => $request->input('border'),
        ];
        
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->input('password'));
        }
        
        DB::connection('mysql3')->table('gc_users')->where('id', $id)->update($data);

        // Send FCM if token exists
        $user = DB::connection('mysql3')->table('gc_users')->where('id', $id)->first();
        if ($user && $user->fcm_token) {
            $this->sendFcm($user->fcm_token, [
                'type' => 'refresh_user',
                'title' => 'Cập nhật tài khoản',
                'body' => 'Thông tin tài khoản của bạn đã được cập nhật.'
            ]);
        }

        return redirect('/admincp/users')->with('success', 'Cập nhật thành viên thành công!');
    }

    private function sendFcm($token, $data)
    {
        $url = 'https://fcm.googleapis.com/fcm/send';
        // Placeholder key - User needs to provide current server key for this to work
        $serverKey = env('FCM_SERVER_KEY', 'AAAA...'); 

        $fields = [
            'to' => $token,
            'data' => $data,
            'notification' => [
                'title' => $data['title'] ?? 'Thông báo',
                'body' => $data['body'] ?? '',
                'sound' => 'default',
            ],
            'priority' => 'high'
        ];

        $headers = [
            'Authorization: key=' . $serverKey,
            'Content-Type: application/json'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));
        $result = curl_exec($ch);
        curl_close($ch);
        
        return $result;
    }

    public function userDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_users')->where('id', $id)->delete();
        return redirect('/admincp/users')->with('success', 'Đã xóa thành viên!');
    }

    // --- IP Blocking ---

    public function blockIp(Request $request, $ip)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_block_ips')->insertOrIgnore(['ip' => $ip, 'reason' => 'manual']);
        return response()->json(['status' => true, 'message' => "Blocked IP: $ip"]);
    }

    public function unblockIp(Request $request, $ip)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_block_ips')->where('ip', $ip)->delete();
        return response()->json(['status' => true, 'message' => "Unblocked IP: $ip"]);
    }

    // --- NEW: Comment Management ---

    public function commentList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $comments = DB::connection('mysql3')->table('gc_comments')
            ->join('gc_users', 'gc_users.id', '=', 'gc_comments.user_id')
            ->join('gc_novels', 'gc_novels.id', '=', 'gc_comments.novel_id')
            ->select('gc_comments.*', 'gc_users.display_name', 'gc_novels.title as novel_title')
            ->orderBy('gc_comments.id', 'desc')
            ->paginate(20);
        return view('admin_comments', ['tab' => 'comments', 'comments' => $comments]);
    }

    public function commentDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_comments')->where('id', $id)->delete();
        return redirect('/admincp/comments')->with('success', 'Đã xóa bình luận!');
    }

    // --- NEW: Cultivation Level Management ---

    public function cultivationList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $levels = DB::connection('mysql3')->table('gc_cultivation_levels')->orderBy('level_order', 'asc')->get();
        return view('admin_cultivation', ['tab' => 'cultivation', 'levels' => $levels]);
    }

    public function cultivationStore(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_cultivation_levels')->insert([
            'name' => $request->input('name'),
            'level_order' => $request->input('level_order')
        ]);
        return redirect('/admincp/cultivation')->with('success', 'Đã thêm cấp độ tu vi mới!');
    }

    public function cultivationUpdate(Request $request, $id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_cultivation_levels')->where('id', $id)->update([
            'name' => $request->input('name'),
            'level_order' => $request->input('level_order')
        ]);
        return redirect('/admincp/cultivation')->with('success', 'Cập nhật cấp độ thành công!');
    }

    public function cultivationDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_cultivation_levels')->where('id', $id)->delete();
        return redirect('/admincp/cultivation')->with('success', 'Đã xóa cấp độ tu vi!');
    }

    // --- NEW: App Version Management ---

    public function versionList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $versions = DB::connection('mysql3')->table('gc_version')->orderBy('id', 'desc')->get();
        return view('admin_versions', ['tab' => 'versions', 'versions' => $versions]);
    }

    public function versionStore(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_version')->insert([
            'version' => $request->input('version'),
            'url' => $request->input('url'),
            'is_update' => $request->input('is_update', 0),
            'status' => $request->input('is_update', 0) == 1 ? 'true' : 'false',
        ]);
        return redirect('/admincp/versions')->with('success', 'Đã thêm phiên bản mới!');
    }

    public function versionUpdate(Request $request, $id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_version')->where('id', $id)->update([
            'version' => $request->input('version'),
            'url' => $request->input('url'),
            'is_update' => $request->input('is_update', 0),
            'status' => $request->input('is_update', 0) == 1 ? 'true' : 'false'
        ]);
        return redirect('/admincp/versions')->with('success', 'Cập nhật phiên bản thành công!');
    }

    public function versionDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_version')->where('id', $id)->delete();
        return redirect('/admincp/versions')->with('success', 'Đã xóa phiên bản!');
    }

    // --- Crawler UI ---

    public function crawlerForm(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        return view('admin_crawler', ['tab' => 'crawler', 'history' => []]);
    }

    public function crawlerRun(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        $url = $request->input('url');
        $action = $request->input('action', 'detect');
        $sTitle = $request->input('selector_title', 'h1');
        $sDesc = $request->input('selector_desc', '.desc');
        $sContent = $request->input('selector_content', '.content');
        $sImg = $request->input('selector_img', 'img.cover');

        if (!$url) return redirect()->back()->with('error', 'Vui lòng nhập URL');

        try {
            $parsedUrl = parse_url($url);
            $origin = ($parsedUrl['scheme'] ?? 'https') . '://' . ($parsedUrl['host'] ?? '');

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_AUTOREFERER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0); // FORCE HTTP/2
            
            $cookie = $request->input('cookie');
            $ua = $request->input('user_agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36');
            
            $headers = [
                'authority: ' . ($parsedUrl['host'] ?? ''),
                'upgrade-insecure-requests: 1',
                'user-agent: ' . $ua,
                'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
                'sec-ch-ua: "Google Chrome";v="123", "Not:A-Brand";v="8", "Chromium";v="123"',
                'sec-ch-ua-mobile: ?0',
                'sec-ch-ua-platform: "Windows"',
                'sec-fetch-site: same-origin',
                'sec-fetch-mode: navigate',
                'sec-fetch-user: ?1',
                'sec-fetch-dest: document',
                'referer: ' . $origin . '/',
                'accept-language: vi-VN,vi;q=0.9,en-US;q=0.8,en;q=0.7',
                'priority: u=0, i',
            ];

            if ($cookie) {
                $headers[] = 'cookie: ' . $cookie;
            }

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            
            $html = curl_exec($ch);
            curl_close($ch);

            if (!$html) throw new \Exception("Không thể tải nội dung từ URL.");

            // IMPROVED: Helper to find content by selector-like string
            $findContent = function($html, $selector) {
                if (empty($selector)) return "";
                // If ID
                if (strpos($selector, '#') === 0) {
                    $id = substr($selector, 1);
                    preg_match('/id="' . $id . '"[^>]*>(.*?)<\//si', $html, $m);
                    return isset($m[1]) ? trim(strip_tags($m[1])) : "";
                }
                // If Class
                if (strpos($selector, '.') === 0) {
                    $class = substr($selector, 1);
                    preg_match('/class="[^"]*' . $class . '[^"]*"[^>]*>(.*?)<\//si', $html, $m);
                    return isset($m[1]) ? trim(strip_tags($m[1], '<p><br><img>')) : "";
                }
                // If Tag
                preg_match('/<' . $selector . '[^>]*>(.*?)<\/' . $selector . '>/si', $html, $m);
                return isset($m[1]) ? trim(strip_tags($m[1])) : "";
            };

            $title = $findContent($html, $sTitle) ?: "Chưa xác định";
            $description = $findContent($html, $sDesc);
            $content = $findContent($html, $sContent);

            // Extract image URL specifically
            $imgUrl = "";
            if ($sImg) {
                if (strpos($sImg, '.') === 0) {
                    $class = substr($sImg, 1);
                    preg_match('/class="[^"]*' . $class . '[^"]*"[^>]*src="([^"]*)"/si', $html, $im);
                    $imgUrl = $im[1] ?? "";
                } else {
                    preg_match('/<' . $sImg . '[^>]*src="([^"]*)"/si', $html, $im);
                    $imgUrl = $im[1] ?? "";
                }
            }

            if ($action === 'test') {
                $previewData = [
                    'title' => $title,
                    'description' => $description,
                    'content' => $content,
                    'img' => $imgUrl,
                    'url' => $url
                ];
                return view('admin_crawler', [
                    'tab' => 'crawler', 
                    'history' => [], 
                    'preview' => $previewData,
                    'inputs' => $request->all()
                ]);
            }

            // If action is detect/store, we could actually save it here
            // For now, mirroring previous success message but with dynamic info
            return redirect()->back()->with('success', "Đã bóc tách thành công: \"$title\". Hệ thống đã nhận diện được nội dung theo quy tắc của bạn.");

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Lỗi crawler: ' . $e->getMessage());
        }
    }

    public function crawlerOtruyenRun(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $slug = $request->input('slug');
        if (!$slug) return redirect()->back()->with('error', 'Vui lòng nhập slug');

        // Call the CrawlerController internally
        $crawler = new CrawlerController();
        $response = $crawler->crawlOtruyen($request);
        $data = $response->getData();

        if ($request->input('preview') == 1) {
            if ($data->status) {
                return view('admin_crawler', [
                    'tab' => 'crawler',
                    'history' => [],
                    'otruyen_preview' => $data,
                    'inputs' => $request->all()
                ]);
            } else {
                return redirect()->back()->with('error', 'Lỗi xem trước: ' . ($data->message ?? 'Không xác định'))->withInput();
            }
        }

        if ($data->status) {
            return redirect()->back()->with('success', "Đã crawl thành công truyện: " . ($data->manga ?? $slug) . ". Số chương mới: " . ($data->new_chapters ?? 0));
        } else {
            return redirect()->back()->with('error', 'Lỗi: ' . ($data->message ?? 'Không xác định'))->withInput();
        }
    }

    public function crawlerProxy(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $url = $request->input('url');
        if (!$url) return "URL required";

        $parsedUrl = parse_url($url);
        $origin = ($parsedUrl['scheme'] ?? 'https') . '://' . ($parsedUrl['host'] ?? '');

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_AUTOREFERER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_2_0);
        
        $cookie = $request->input('cookie');
        $ua = $request->input('user_agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36');

        $headers = [
            'authority: ' . ($parsedUrl['host'] ?? ''),
            'upgrade-insecure-requests: 1',
            'user-agent: ' . $ua,
            'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'sec-fetch-site: same-origin',
            'sec-fetch-mode: navigate',
            'sec-fetch-user: ?1',
            'sec-fetch-dest: document',
            'referer: ' . $origin . '/',
            'accept-language: vi-VN,vi;q=0.9,en-US;q=0.8,en;q=0.7',
        ];

        if ($cookie) {
            $headers[] = 'cookie: ' . $cookie;
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        $html = curl_exec($ch);
        curl_close($ch);

        $baseUrl = $origin;
        
        // Inject Assistant Script
        $script = '
        <style>
            .crawler-highlight { outline: 2px solid #3b82f6 !important; background-color: rgba(59, 130, 246, 0.2) !important; cursor: crosshair !important; }
        </style>
        <script>
            document.addEventListener("mouseover", function(e) {
                e.target.classList.add("crawler-highlight");
            }, true);
            document.addEventListener("mouseout", function(e) {
                e.target.classList.remove("crawler-highlight");
            }, true);
            document.addEventListener("click", function(e) {
                e.preventDefault();
                e.stopPropagation();
                let el = e.target;
                let selector = el.tagName.toLowerCase();
                if (el.id) selector = "#" + el.id;
                else if (el.className) {
                    let firstClass = el.className.split(" ")[0].trim();
                    if (firstClass && firstClass !== "crawler-highlight") selector = "." + firstClass;
                }
                window.parent.postMessage({ type: "selector_selected", selector: selector }, "*");
            }, true);
        </script>';

        $html = str_replace('</head>', $script . '</head>', $html);
        
        // Basic Fix for relative links (rough but works for assets)
        $html = preg_replace('/href="\/([^"]*)"/i', 'href="' . $baseUrl . '/$1"', $html);
        $html = preg_replace('/src="\/([^"]*)"/i', 'src="' . $baseUrl . '/$1"', $html);

        return response($html);
    }

    // --- Cache Management ---

    public function cacheManager(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;

        $cacheKeys = [
            'game:pet:species'  => ['label' => 'Pet Species',  'ttl' => '1 giờ',   'icon' => 'fa-dragon'],
            'game:pet:shop'     => ['label' => 'Game Shop',    'ttl' => '5 phút',  'icon' => 'fa-store'],
            'game:pet:dungeons' => ['label' => 'Dungeons',     'ttl' => '10 phút', 'icon' => 'fa-dungeon'],
        ];

        $status = [];
        foreach ($cacheKeys as $key => $info) {
            $status[$key] = array_merge($info, [
                'cached'      => Cache::has($key),
                'value_count' => Cache::has($key) ? count((array) Cache::get($key)) : 0,
            ]);
        }

        return view('admin_cache', [
            'tab'    => 'cache',
            'status' => $status,
        ]);
    }

    public function clearGameCache(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;

        $key  = $request->input('key', 'all');
        $keys = ['game:pet:species', 'game:pet:shop', 'game:pet:dungeons'];

        if ($key === 'all') {
            foreach ($keys as $k) Cache::forget($k);
            $msg = 'Đã xóa toàn bộ game cache!';
        } elseif (in_array($key, $keys)) {
            Cache::forget($key);
            $msg = "Đã xóa cache: $key";
        } else {
            return redirect('/admincp/cache')->with('error', 'Key không hợp lệ!');
        }

        return redirect('/admincp/cache')->with('success', $msg);
    }

    // --- NEW: Ad Config Management ---

    public function adList(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        $ads = DB::connection('mysql3')->table('gc_ad_configs')->orderBy('id', 'desc')->get();
        return view('admin_ads', ['tab' => 'ads', 'ads' => $ads]);
    }

    public function adStore(Request $request)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        DB::connection('mysql3')->table('gc_ad_configs')->insert([
            'type' => $request->input('type'),
            'value' => $request->input('value'),
            'description' => $request->input('description'),
            'created_at' => now()
        ]);
        
        return redirect('/admincp/ads')->with('success', 'Đã lưu cấu hình quảng cáo!');
    }

    public function adUpdate(Request $request, $id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        
        DB::connection('mysql3')->table('gc_ad_configs')->where('id', $id)->update([
            'type' => $request->input('type'),
            'value' => $request->input('value'),
            'description' => $request->input('description'),
        ]);
        
        return redirect('/admincp/ads')->with('success', 'Đã cập nhật cấu hình quảng cáo!');
    }

    public function adDelete($id)
    {
        if ($auth = $this->checkAuth()) return $auth;
        DB::connection('mysql3')->table('gc_ad_configs')->where('id', $id)->delete();
        return redirect('/admincp/ads')->with('success', 'Đã xóa cấu hình!');
    }

    public function clearStatsCache()
    {
        if ($auth = $this->checkAuth()) return $auth;
        Cache::forget('dashboard_top_api');
        Cache::forget('dashboard_top_ip');
        return response()->json(['status' => true, 'message' => 'Đã xóa bộ nhớ đệm thống kê!']);
    }
}

