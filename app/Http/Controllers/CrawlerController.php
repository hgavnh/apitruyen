<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

class CrawlerController extends Controller
{
    private $SECRET_KEY = "Crawler-Secret-Key-2024"; // You can change this later

    private function validateSecret(Request $request)
    {
        $key = $request->header('X-Crawler-Key');
        return $key === $this->SECRET_KEY;
    }

    public function storeNovel(Request $request)
    {
        if (!$this->validateSecret($request)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $title = $request->input('title');
        if (!$title) return response()->json(['status' => false, 'message' => 'Title is required'], 400);

        // Check if novel exists
        $existing = DB::connection('mysql3')->table('gc_novels')->where('title', $title)->first();
        if ($existing) {
            return response()->json(['status' => true, 'id' => $existing->id, 'message' => 'Novel already exists', 'is_new' => false]);
        }

        $id = DB::connection('mysql3')->table('gc_novels')->insertGetId([
            'title' => $title,
            'description' => $request->input('description', ''),
            'content' => $request->input('content', ''),
            'author' => $request->input('author', 'Ẩn danh'),
            'img' => $request->input('img', ''),
            'cover' => $request->input('cover', ''),
            'status' => $request->input('status', 'Đang cập nhật'),
            'type' => $request->input('type', 'Truyện chữ'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['status' => true, 'id' => $id, 'message' => 'Novel created successfully', 'is_new' => true]);
    }

    public function storeChapter(Request $request)
    {
        if (!$this->validateSecret($request)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $novelId = $request->input('novel_id');
        $title = $request->input('title');
        $content = $request->input('content');

        if (!$novelId || !$title || !$content) {
            return response()->json(['status' => false, 'message' => 'Missing required fields'], 400);
        }

        // Check for duplicate chapter
        $existing = DB::connection('mysql3')->table('gc_chapters')
            ->where('novels', $novelId)
            ->where('title', $title)
            ->first();

        if ($existing) {
            return response()->json(['status' => true, 'id' => $existing->id, 'message' => 'Chapter already exists', 'is_new' => false]);
        }

        $id = DB::connection('mysql3')->table('gc_chapters')->insertGetId([
            'novels' => $novelId,
            'title' => $title,
            'content' => $content,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

    }

    public function crawlOtruyen(Request $request)
    {
        $slug = $request->input('slug');
        if (!$slug) return response()->json(['status' => false, 'message' => 'Slug is required'], 400);

        $baseUrl = "https://otruyenapi.com/v1/api/truyen-tranh/";
        $cdn = "https://sv1.otruyencdn.com";
        $imgCdn = "https://otruyenapi.com/uploads/comics/"; // CDN cho ảnh bìa
        $isPreview = $request->input('preview') == 1;

        try {
            $response = Http::timeout(30)->get($baseUrl . $slug);
            if ($response->failed()) return response()->json(['status' => false, 'message' => 'Failed to fetch manga detail'], 500);

            $data = $response->json();
            if ($data['status'] !== 'success') return response()->json(['status' => false, 'message' => 'API returned error'], 500);

            $item = $data['data']['item'];
            $title = (string)$item['name'];
            $thumb = !empty($item['thumb_url']) ? $imgCdn . $item['thumb_url'] : '';
            $poster = !empty($item['thumb_url']) ? $imgCdn . $item['thumb_url'] : '';
            
            if ($isPreview) {
                // Lấy chap đầu tiên để xem trước
                $firstChap = $item['chapters'][0]['server_data'][0] ?? null;
                $previewImages = [];
                if ($firstChap) {
                    $chapResp = Http::timeout(20)->get($firstChap['chapter_api_data']);
                    if ($chapResp->successful()) {
                        $chapContent = $chapResp->json();
                        $chapItem = $chapContent['data']['item'];
                        $chapPath = $chapItem['chapter_path'];
                        foreach (array_slice($chapItem['chapter_image'], 0, 5) as $img) {
                            $previewImages[] = $cdn . '/' . $chapPath . '/' . $img['image_file'];
                        }
                    }
                }

                return response()->json([
                    'status' => true,
                    'preview' => true,
                    'manga' => [
                        'title' => $title,
                        'description' => strip_tags((string)($item['content'] ?? '')),
                        'author' => is_array($item['author']) ? implode(', ', $item['author']) : ($item['author'] ?? 'Ẩn danh'),
                        'img' => $thumb,
                        'cover' => $poster,
                        'status' => $item['status'] === 'ongoing' ? 'Đang cập nhật' : 'Hoàn thành',
                    ],
                    'first_chapter' => [
                        'name' => $firstChap['chapter_name'] ?? 'N/A',
                        'images' => $previewImages
                    ]
                ]);
            }

            // Check if novel exists
            $existing = DB::connection('mysql3')->table('gc_novels')->where('title', $title)->first();
            $novelId = $existing ? $existing->id : null;

            if (!$novelId) {
                // Xử lý author là array hoặc string
                $author = $item['author'] ?? 'Ẩn danh';
                if (is_array($author)) $author = implode(', ', $author);

                $novelId = DB::connection('mysql3')->table('gc_novels')->insertGetId([
                    'title' => $title,
                    'description' => strip_tags((string)($item['content'] ?? '')),
                    'content' => strip_tags((string)($item['content'] ?? '')),
                    'author' => (string)$author,
                    'img' => (string)$thumb,
                    'cover' => (string)$poster,
                    'status' => $item['status'] === 'ongoing' ? 1 : 2,
                    'type' => 2,
                    'view' => 0,
                    'rate' => 0,
                    'chapters' => '0',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Tối ưu: Lấy toàn bộ danh sách chương đã có trong 1 truy vấn
            $existingChapters = DB::connection('mysql3')->table('gc_chapters')
                ->where('novels', $novelId)
                ->pluck('title')
                ->toArray();

            $chapters = $item['chapters'][0]['server_data'] ?? [];
            $newChaptersCount = 0;

            foreach ($chapters as $ch) {
                $chapterName = $ch['chapter_name'];
                $chapterApi = $ch['chapter_api_data'];
                $chapterTitle = "Chapter " . (string)$chapterName;

                if (in_array($chapterTitle, $existingChapters)) continue;

                // Fetch chapter images
                $chapResponse = Http::timeout(30)->get($chapterApi);
                if ($chapResponse->successful()) {
                    $chapData = $chapResponse->json();
                    $chapItem = $chapData['data']['item'];
                    $chapPath = $chapItem['chapter_path'];
                    $images = [];

                    foreach ($chapItem['chapter_image'] as $img) {
                        $images[] = $cdn . '/' . $chapPath . '/' . $img['image_file'];
                    }

                    $htmlContent = "";
                    foreach ($images as $imgUrl) {
                        $htmlContent .= '<img src="' . $imgUrl . '" style="width: 100%; display: block; margin-bottom: 5px;">';
                    }

                    DB::connection('mysql3')->table('gc_chapters')->insert([
                        'novels' => $novelId,
                        'title' => "Chapter " . (string)$chapterName,
                        'content' => $htmlContent,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $newChaptersCount++;
                }
            }

            // Update total chapters count in novel
            $totalChaptersCount = DB::connection('mysql3')->table('gc_chapters')->where('novels', $novelId)->count();
            DB::connection('mysql3')->table('gc_novels')->where('id', $novelId)->update(['chapters' => (string)$totalChaptersCount]);

            return response()->json([
                'status' => true,
                'message' => 'Thành công!',
                'manga' => $title,
                'new_chapters' => $newChaptersCount
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
