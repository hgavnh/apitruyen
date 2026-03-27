@extends('admin_layout')

@section('title', 'Crawler Tool')
@section('header_title', 'Công cụ Crawler Tự động')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Form Side -->
    <div class="lg:col-span-1 space-y-6">
        <!-- Quick Crawler Otruyen -->
        <div class="card border-emerald-500/30">
            <div class="card-header bg-emerald-500/5">
                <h3 class="card-title text-emerald-400"><i class="fa-solid fa-bolt"></i> Quick Crawler (Otruyen)</h3>
            </div>
            <div class="p-6">
                <form action="/admincp/crawler/otruyen-run" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">Manga Slug (Otruyen.com)</label>
                        <input type="text" name="slug" required class="form-input border-emerald-500/20" placeholder="the-gioi-hoan-my">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="submit" name="preview" value="1" class="btn bg-slate-700 hover:bg-slate-600 text-white justify-center">
                            <i class="fa-solid fa-eye"></i> Xem trước
                        </button>
                        <button type="submit" class="btn bg-emerald-600 hover:bg-emerald-500 text-white justify-center">
                            <i class="fa-solid fa-download"></i> Crawl ngay
                        </button>
                    </div>
                    <p class="text-[10px] text-slate-500 italic mt-2">
                        * Tự động lấy metadata & chapters từ OtruyenAPI.
                    </p>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-spider text-blue-400"></i> Cấu hình Crawler</h3>
            </div>
            <div class="p-6">
                <form action="/admincp/crawler/run" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">URL Mục tiêu</label>
                        <input type="url" name="url" required class="form-input" placeholder="https://example.com/truyen-xyz" value="{{ $inputs['url'] ?? '' }}">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-400 mb-1 flex justify-between">
                                Selector Tiêu đề
                                <button type="button" onclick="openPicker('selector_title')" class="text-blue-400 hover:text-blue-300 text-xs"><i class="fa-solid fa-arrow-pointer"></i> Chọn từ trang</button>
                            </label>
                            <input type="text" id="selector_title" name="selector_title" class="form-input" placeholder="h1" value="{{ $inputs['selector_title'] ?? 'h1' }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-400 mb-1 flex justify-between">
                                Selector Mô tả
                                <button type="button" onclick="openPicker('selector_desc')" class="text-blue-400 hover:text-blue-300 text-xs"><i class="fa-solid fa-arrow-pointer"></i> Chọn từ trang</button>
                            </label>
                            <input type="text" id="selector_desc" name="selector_desc" class="form-input" placeholder=".description" value="{{ $inputs['selector_desc'] ?? '.desc' }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1 flex justify-between">
                            Selector Nội dung/Chương
                            <button type="button" onclick="openPicker('selector_content')" class="text-blue-400 hover:text-blue-300 text-xs"><i class="fa-solid fa-arrow-pointer"></i> Chọn từ trang</button>
                        </label>
                        <input type="text" id="selector_content" name="selector_content" class="form-input" placeholder=".chapter-content" value="{{ $inputs['selector_content'] ?? '.content' }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">Selector Ảnh bìa</label>
                        <input type="text" id="selector_img" name="selector_img" class="form-input" placeholder=".cover img" value="{{ $inputs['selector_img'] ?? 'img.cover' }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1 flex justify-between">
                            Cookie (Tùy chọn)
                            <span class="text-[10px] text-slate-500 italic">Dùng để vượt Cloudflare</span>
                        </label>
                        <textarea name="cookie" class="form-input text-xs h-20" placeholder="cf_clearance=...; _ga=...;">{{ $inputs['cookie'] ?? '' }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">User-Agent</label>
                        <input type="text" name="user_agent" id="user_agent" class="form-input text-xs" placeholder="Mozilla/5.0 ..." value="{{ $inputs['user_agent'] ?? '' }}">
                        <p class="text-[10px] text-slate-500 mt-1 italic">* Tự động nhận diện theo trình duyệt của bạn để khớp với Cookie.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">Loại hành động</label>
                        <select name="action" class="form-input">
                            <option value="test" {{ (isset($inputs['action']) && $inputs['action'] == 'test') ? 'selected' : '' }}>Chỉ kiểm tra (Hiện bản mẫu)</option>
                            <option value="detect" {{ (isset($inputs['action']) && $inputs['action'] == 'detect') ? 'selected' : '' }}>Tự động nhận diện & Đăng</option>
                        </select>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="btn btn-primary w-full justify-center">
                            <i class="fa-solid fa-play"></i> Bắt đầu Crawler
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mt-6">
            <div class="card-header">
                <h3 class="card-title text-emerald-400"><i class="fa-solid fa-circle-info"></i> Hướng dẫn</h3>
            </div>
            <div class="p-6 text-sm text-slate-400 space-y-3">
                <p><strong class="text-slate-200">Bước 1:</strong> Tìm truyện bạn muốn lấy dữ liệu.</p>
                <p><strong class="text-slate-200">Bước 2:</strong> Copy URL và dán vào ô bên trên.</p>
                <p><strong class="text-slate-200">Bước 3:</strong> Nhấn nút "Bắt đầu", hệ thống sẽ tự động bóc tách và tạo truyện/chương tương ứng vào Database của bạn.</p>
                <div class="p-3 bg-blue-500/5 border border-blue-500/20 rounded-lg text-blue-300">
                    <i class="fa-solid fa-lightbulb"></i> Mẹo: Bạn có thể cấu hình thêm các bộ lọc bóc tách trong <code>AdminController.php</code>.
                </div>
            </div>
        </div>
    </div>

    <!-- Stats/Logs Side -->
    <div class="lg:col-span-2 space-y-8">
        @if(isset($otruyen_preview))
        <div class="card border-emerald-500/50 ring-1 ring-emerald-500/20 mb-8">
            <div class="card-header bg-emerald-500/10">
                <h3 class="card-title text-emerald-400"><i class="fa-solid fa-bolt"></i> XEM TRƯỚC OTRUYEN</h3>
                <span class="badge bg-emerald-500 text-white">Chế độ xem trước</span>
            </div>
            <div class="p-6">
                <div class="flex flex-col md:flex-row gap-6">
                    @if($otruyen_preview->manga->img)
                    <div class="w-full md:w-32 h-44 rounded-lg overflow-hidden bg-slate-800 shrink-0 border border-slate-700">
                        <img src="{{ $otruyen_preview->manga->img }}" class="w-full h-full object-cover" onerror="this.src='https://via.placeholder.com/150x200?text=No+Image'">
                    </div>
                    @endif
                    <div class="flex-1 space-y-4">
                        <div class="flex justify-between items-start">
                            <div>
                                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Manga</h4>
                                <p class="text-xl font-bold text-white">{{ $otruyen_preview->manga->title }}</p>
                                <p class="text-sm text-slate-400">Tác giả: {{ $otruyen_preview->manga->author }} | {{ $otruyen_preview->manga->status }}</p>
                            </div>
                            <form action="/admincp/crawler/otruyen-run" method="POST">
                                @csrf
                                <input type="hidden" name="slug" value="{{ $inputs['slug'] ?? '' }}">
                                <button type="submit" class="btn bg-emerald-600 hover:bg-emerald-500 text-white">
                                    <i class="fa-solid fa-cloud-arrow-down"></i> Lưu vào DB ngay
                                </button>
                            </form>
                        </div>
                        
                        <div>
                            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Mô tả</h4>
                            <div class="text-sm text-slate-300 line-clamp-2 italic">
                                {!! $otruyen_preview->manga->description !!}
                            </div>
                        </div>

                        <div>
                            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Bản xem chương 1 ({{ $otruyen_preview->first_chapter->name }}):</h4>
                            <div class="flex gap-2 overflow-x-auto pb-2">
                                @foreach($otruyen_preview->first_chapter->images as $img)
                                <img src="{{ $img }}" class="h-40 rounded border border-slate-700">
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if(isset($preview))
        <div class="card border-blue-500/50 ring-1 ring-blue-500/20">
            <div class="card-header bg-blue-500/10">
                <h3 class="card-title text-blue-400"><i class="fa-solid fa-eye"></i> XEM TRƯỚC KẾT QUẢ (BẢN MẪU)</h3>
                <span class="badge bg-blue-500 text-white">Chế độ kiểm tra</span>
            </div>
            <div class="p-6">
                <div class="flex flex-col md:flex-row gap-6">
                    @if($preview['img'])
                    <div class="w-full md:w-32 h-44 rounded-lg overflow-hidden bg-slate-800 shrink-0 border border-slate-700">
                        <img src="{{ $preview['img'] }}" class="w-full h-full object-cover" onerror="this.src='https://via.placeholder.com/150x200?text=No+Image'">
                    </div>
                    @endif
                    <div class="flex-1 space-y-4">
                        <div>
                            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tiêu đề bóc tách được</h4>
                            <p class="text-xl font-bold text-white">{{ $preview['title'] }}</p>
                        </div>
                        
                        @if($preview['description'])
                        <div>
                            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Mô tả tóm tắt</h4>
                            <div class="text-sm text-slate-300 line-clamp-3 bg-slate-900/50 p-3 rounded border border-slate-800">
                                {!! $preview['description'] !!}
                            </div>
                        </div>
                        @endif

                        @if($preview['content'])
                        <div>
                            <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nội dung chương (Dự kiến)</h4>
                            <div class="text-sm text-slate-400 max-h-40 overflow-y-auto bg-black/20 p-4 rounded font-serif italic border border-slate-800">
                                {!! nl2br(e(substr(strip_tags($preview['content']), 0, 500))) !!}...
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
                
                <div class="mt-6 flex gap-3">
                    <div class="px-3 py-2 bg-emerald-500/10 text-emerald-400 rounded text-xs border border-emerald-500/20">
                        <i class="fa-solid fa-check-double"></i> Mọi thứ có vẻ ổn? Chuyển sang "Tự động đăng" để lưu vào DB.
                    </div>
                </div>
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fa-solid fa-list-ul text-emerald-400"></i> Kết quả xử lý gần đây</h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>URL</th>
                            <th>Loại</th>
                            <th>Trạng thái</th>
                            <th>Kết quả</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(isset($history) && count($history) > 0)
                            @foreach($history as $log)
                            <tr>
                                <td class="whitespace-nowrap">{{ $log->created_at }}</td>
                                <td class="max-w-xs truncate">{{ $log->url }}</td>
                                <td><span class="badge badge-method">{{ $log->type }}</span></td>
                                <td><span class="badge bg-emerald-500/10 text-emerald-400">{{ $log->status }}</span></td>
                                <td class="text-slate-400">{{ $log->message }}</td>
                            </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="text-center py-12 text-slate-500">
                                    <i class="fa-solid fa-ghost text-4xl mb-4 block"></i>
                                    Chưa có dữ liệu xử lý nào.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<!-- Modal for Visual Selector -->
<div id="picker-modal" class="fixed inset-0 z-[100] hidden flex flex-col bg-slate-900">
    <div class="h-14 bg-slate-800 border-b border-slate-700 flex items-center justify-between px-6">
        <div class="flex items-center gap-4">
            <h3 class="font-bold text-white flex items-center gap-2"><i class="fa-solid fa-arrow-pointer text-blue-400"></i> Selector Picker</h3>
            <span class="text-xs text-slate-400">Di chuột vào phần tử và click để chọn.</span>
        </div>
        <button onclick="closePicker()" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
    </div>
    <div class="flex-1 overflow-hidden relative">
        <iframe id="picker-iframe" class="w-full h-full bg-white"></iframe>
        <div id="picker-loader" class="absolute inset-0 bg-slate-900/80 flex items-center justify-center hidden">
            <div class="flex flex-col items-center gap-3">
                <i class="fa-solid fa-spinner fa-spin text-3xl text-blue-500"></i>
                <p class="text-sm text-slate-300">Đang nạp trang web...</p>
            </div>
        </div>
    </div>
</div>

<script>
    let activeTargetId = null;

    function openPicker(targetId) {
        let url = document.getElementsByName('url')[0].value;
        let cookie = document.getElementsByName('cookie')[0].value;
        let ua = document.getElementById('user_agent').value;
        if (!url) {
            alert('Vui lòng nhập URL trước khi chọn!');
            return;
        }
        activeTargetId = targetId;
        const modal = document.getElementById('picker-modal');
        const iframe = document.getElementById('picker-iframe');
        const loader = document.getElementById('picker-loader');
        
        modal.classList.remove('hidden');
        loader.classList.remove('hidden');
        iframe.src = '/admincp/crawler/proxy?url=' + encodeURIComponent(url) + '&cookie=' + encodeURIComponent(cookie) + '&user_agent=' + encodeURIComponent(ua);
        
        iframe.onload = function() {
            loader.classList.add('hidden');
        };
    }

    // Auto-fill User-Agent if empty
    window.addEventListener('load', function() {
        const uaField = document.getElementById('user_agent');
        if (!uaField.value) {
            uaField.value = navigator.userAgent;
        }
    });

    function closePicker() {
        document.getElementById('picker-modal').classList.add('hidden');
        document.getElementById('picker-iframe').src = '';
    }

    window.addEventListener('message', function(event) {
        if (event.data && event.data.type === 'selector_selected') {
            if (activeTargetId) {
                document.getElementById(activeTargetId).value = event.data.selector;
                showToast('Đã chọn: ' + event.data.selector);
                closePicker();
            }
        }
    });
</script>
@endsection
