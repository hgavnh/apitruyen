<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - App Truyen</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background-color: #0f172a; /* Slate 900 */
            color: #f8fafc; /* Slate 50 */
            font-family: 'Inter', sans-serif;
        }
        
        .card {
            background-color: #1e293b; /* Slate 800 */
            border: 1px solid #334155; /* Slate 700 */
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid #334155;
            background-color: rgba(15, 23, 42, 0.3);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-title {
            font-size: 1.125rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-container {
            flex-grow: 1;
            overflow-y: auto;
            max-height: 500px;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #1e293b; }
        ::-webkit-scrollbar-thumb { background: #475569; border-radius: 10px; }

        table { width: 100%; text-align: left; border-collapse: collapse; }
        th {
            background-color: #0f172a;
            color: #94a3b8;
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        td { padding: 0.875rem 1.5rem; border-bottom: 1px solid #334155; font-size: 0.875rem; }
        tr:hover td { background-color: rgba(255, 255, 255, 0.02); }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.25rem;
            border-radius: 0.5rem;
            color: #94a3b8;
            transition: all 0.2s;
            font-weight: 500;
        }
        .sidebar-link:hover, .sidebar-link.active {
            color: #f8fafc;
            background-color: #334155;
        }
        .sidebar-link.active {
            background-color: #3b82f6;
            color: white;
        }

        .badge {
            padding: 0.25rem 0.625rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .badge-method { background-color: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); }
        .badge-status { background-color: rgba(74, 222, 128, 0.1); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.2); }

        .btn {
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
        }
        .btn-primary { background-color: #3b82f6; color: white; }
        .btn-primary:hover { background-color: #2563eb; }
        .btn-danger { background-color: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-danger:hover { background-color: #ef4444; color: white; }

        .form-input {
            background-color: #0f172a;
            border: 1px solid #334155;
            color: white;
            border-radius: 0.5rem;
            padding: 0.625rem 1rem;
            width: 100%;
        }
        .form-input:focus { border-color: #3b82f6; outline: none; }
    </style>
</head>
<body class="h-screen flex overflow-hidden">

    @php $cTab = $tab ?? 'analytics'; @endphp

    <!-- Sidebar -->
    <aside class="w-64 bg-slate-800 border-r border-slate-700 flex flex-col">
        <div class="p-6">
            <h1 class="text-xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-emerald-400 flex items-center gap-2">
                <i class="fa-solid fa-rocket text-blue-400"></i> Admin Panel
            </h1>
        </div>
        
        <nav class="flex-1 px-4 space-y-2">
            <a href="/admincp" class="sidebar-link {{ $cTab == 'analytics' ? 'active' : '' }}">
                <i class="fa-solid fa-chart-line w-5"></i> Dashboard
            </a>
            <a href="/admincp/novels" class="sidebar-link {{ $cTab == 'novels' ? 'active' : '' }}">
                <i class="fa-solid fa-book w-5"></i> Quản lý truyện
            </a>
            <a href="/admincp/notifications" class="sidebar-link {{ $cTab == 'notifications' ? 'active' : '' }}">
                <i class="fa-solid fa-bell w-5"></i> Thông báo
            </a>
            <a href="/admincp/reports" class="sidebar-link {{ $cTab == 'reports' ? 'active' : '' }}">
                <i class="fa-solid fa-bug w-5"></i> Báo cáo lỗi
            </a>
        </nav>

        <div class="p-4 border-t border-slate-700">
            <div class="flex items-center gap-3 mb-4 px-2">
                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-xs font-bold">
                    {{ strtoupper(substr(session('devtool_user')['username'] ?? 'A', 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-medium truncate">{{ session('devtool_user')['display_name'] ?? 'Admin' }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ session('devtool_user')['username'] ?? '' }}</p>
                </div>
            </div>
            <a href="/admincp/logout" class="sidebar-link text-red-400 hover:bg-red-400/10">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Đăng xuất
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col overflow-hidden bg-slate-900">
        
        <!-- Header area within content -->
        <header class="h-16 border-bottom border-slate-700 bg-slate-800/50 flex items-center justify-between px-8">
            <h2 class="text-lg font-semibold">
                @if($cTab == 'analytics') Bảng điều khiển API @endif
                @if($cTab == 'novels') Danh sách truyện @endif
                @if($cTab == 'notifications') Quản lý thông báo @endif
                @if($cTab == 'reports') Danh sách báo cáo lỗi @endif
            </h2>

            @if($cTab == 'analytics')
            <div class="flex items-center gap-2 bg-slate-800 px-4 py-1.5 rounded-full border border-slate-700">
                <span class="relative flex h-2 w-2">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                </span>
                <span class="text-xs text-slate-300 font-medium" id="status-indicator">Connected (Live)</span>
            </div>
            @endif
        </header>

        <div class="flex-1 overflow-y-auto p-8">
            
            @if(session('success'))
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
            </div>
            @endif

            <!-- CONTENT: ANALYTICS -->
            @if($cTab == 'analytics')
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 h-full">
                <!-- Top APIs Card -->
                <div class="card bg-slate-800 border-none">
                    <div class="card-header border-slate-700">
                        <h2 class="card-title text-blue-400"><i class="fa-solid fa-chart-bar"></i> Top Endpoints</h2>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead><tr><th>Endpoint URL</th><th class="text-right">Hits</th></tr></thead>
                            <tbody id="top-api-body"></tbody>
                        </table>
                    </div>
                </div>
                <!-- Top IPs Card -->
                <div class="card bg-slate-800 border-none">
                    <div class="card-header border-slate-700">
                        <h2 class="card-title text-emerald-400"><i class="fa-solid fa-users"></i> Top Active IPs</h2>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead><tr><th>IP Address</th><th class="text-right">Requests</th><th class="text-right">Action</th></tr></thead>
                            <tbody id="top-ip-body"></tbody>
                        </table>
                    </div>
                </div>
                <!-- Blocked IPs Card -->
                <div class="card bg-slate-800 border-none h-80">
                    <div class="card-header border-slate-700 bg-red-900/10">
                        <h2 class="card-title text-red-500"><i class="fa-solid fa-shield-halved"></i> Blocked IPs</h2>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead><tr><th>IP Address</th><th class="text-right">Action</th></tr></thead>
                            <tbody id="blocked-body"></tbody>
                        </table>
                    </div>
                </div>
                <!-- Live Traffic Card -->
                <div class="card bg-slate-800 border-none flex-grow">
                    <div class="card-header border-slate-700 bg-purple-900/10">
                        <h2 class="card-title text-purple-400"><i class="fa-solid fa-clock-rotate-left"></i> Live Traffic</h2>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead><tr><th>Time</th><th>Method</th><th>Target</th><th>IP Addr</th><th>Status</th></tr></thead>
                            <tbody id="logs-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            <!-- CONTENT: NOVELS -->
            @if($cTab == 'novels')
            <div class="space-y-6">
                <!-- Add Novel Section -->
                <div class="card bg-slate-800 border-none">
                    <div class="card-header border-slate-700">
                        <h2 class="card-title text-blue-400"><i class="fa-solid fa-plus-circle"></i> Đăng truyện mới</h2>
                    </div>
                    <div class="p-6">
                        <form action="/admincp/novels/store" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @csrf
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-slate-400">Tiêu đề</label>
                                <input type="text" name="title" class="form-input" required placeholder="Nhập tên truyện...">
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-slate-400">Tác giả</label>
                                <input type="text" name="author" class="form-input" placeholder="Tên tác giả...">
                            </div>
                            <div class="space-y-2 md:col-span-2">
                                <label class="text-xs font-semibold text-slate-400">Mô tả ngắn</label>
                                <textarea name="description" class="form-input h-20" placeholder="Mô tả tóm tắt..."></textarea>
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-slate-400">ID Ảnh Thumb (URL/Path)</label>
                                <input type="text" name="img" class="form-input" placeholder="/covers/example.jpg">
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-slate-400">ID Ảnh Cover (URL/Path)</label>
                                <input type="text" name="cover" class="form-input" placeholder="/covers/cover.jpg">
                            </div>
                            <div class="md:col-span-2 pt-4">
                                <button type="submit" class="btn btn-primary w-full justify-center">
                                    <i class="fa-solid fa-save"></i> Lưu truyện
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Novel List -->
                <div class="card bg-slate-800 border-none">
                    <div class="table-container max-h-none">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Ảnh</th>
                                    <th>Tiêu đề</th>
                                    <th>Tác giả</th>
                                    <th>Ngày tạo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($novels as $novel)
                                <tr>
                                    <td class="text-slate-500">#{{ $novel->id }}</td>
                                    <td><img src="{{ Str::startsWith($novel->img, 'http') ? $novel->img : env('APP_IMAGE').$novel->img }}" class="w-10 h-14 object-cover rounded shadow"></td>
                                    <td class="font-semibold text-slate-200">{{ $novel->title }}</td>
                                    <td class="text-slate-400">{{ $novel->author }}</td>
                                    <td class="text-xs text-slate-500">{{ $novel->created_at }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-slate-700">
                        {{ $novels->links() }}
                    </div>
                </div>
            </div>
            @endif

            <!-- CONTENT: NOTIFICATIONS -->
            @if($cTab == 'notifications')
            <div class="space-y-6">
                <div class="card bg-slate-800 border-none">
                    <div class="card-header border-slate-700">
                        <h2 class="card-title text-emerald-400"><i class="fa-solid fa-paper-plane"></i> Gửi thông báo hệ thống</h2>
                    </div>
                    <div class="p-6">
                        <form action="/admincp/notifications/store" method="POST" class="space-y-4">
                            @csrf
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-slate-400">Tiêu đề thông báo</label>
                                <input type="text" name="title" class="form-input" required placeholder="Nhập tiêu đề...">
                            </div>
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-slate-400">Nội dung</label>
                                <textarea name="content" class="form-input h-32" required placeholder="Nhập nội dung thông báo..."></textarea>
                            </div>
                            <div class="pt-2">
                                <button type="submit" class="btn btn-primary bg-emerald-600 hover:bg-emerald-700">
                                    <i class="fa-solid fa-bullhorn"></i> Phát hành ngay
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card bg-slate-800 border-none">
                    <div class="card-header border-slate-700">
                        <h2 class="card-title text-slate-400">Lịch sử thông báo</h2>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead><tr><th>ID</th><th>Tiêu đề</th><th>Nội dung</th><th>Ngày tạo</th></tr></thead>
                            <tbody>
                                @foreach($notifications as $noti)
                                <tr>
                                    <td class="text-slate-500">#{{ $noti->id }}</td>
                                    <td class="font-medium">{{ $noti->title }}</td>
                                    <td class="text-slate-400 truncate max-w-xs">{{ $noti->content }}</td>
                                    <td class="text-xs text-slate-500">{{ $noti->created_at }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-slate-700">
                        {{ $notifications->links() }}
                    </div>
                </div>
            </div>
            @endif

            <!-- CONTENT: REPORTS -->
            @if($cTab == 'reports')
            <div class="card bg-slate-800 border-none">
                <div class="table-container max-h-none">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Truyện</th>
                                <th>Người báo</th>
                                <th>Loại lỗi</th>
                                <th>Nội dung</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reports as $report)
                            <tr>
                                <td class="text-slate-500">#{{ $report->id }}</td>
                                <td class="font-medium text-blue-400">{{ $report->novel_title }}</td>
                                <td class="text-slate-300">{{ $report->user_name ?? 'Khách' }}</td>
                                <td><span class="badge badge-method bg-red-500/10 text-red-400 border-red-500/20">{{ $report->type }}</span></td>
                                <td class="text-slate-400 italic">"{{ $report->message }}"</td>
                                <td class="text-xs text-slate-500">{{ $report->created_at }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-slate-700">
                    {{ $reports->links() }}
                </div>
            </div>
            @endif

        </div>
    </main>

    <!-- Toast Notifications Container -->
    <div id="toast-container"></div>

    @if($cTab == 'analytics')
    <script>
        let blockedIpsList = [];
        function generateApiRows(data) {
            return data.map(item => `<tr><td class="text-slate-300 truncate max-w-xs" title="${item.url}">${item.url}</td><td class="text-right"><span class="number-cell text-emerald-400 font-bold">${item.total.toLocaleString()}</span></td></tr>`).join('');
        }
        function generateIpRows(data) {
            return data.map(item => {
                const isBlocked = blockedIpsList.includes(item.ip);
                const actionBtn = isBlocked ? `<span class="text-xs text-red-400 font-medium"><i class="fa-solid fa-ban mr-1"></i>Blocked</span>` : `<button onclick="performAction('block', '${item.ip}')" class="btn btn-danger text-xs py-1"><i class="fa-solid fa-lock"></i></button>`;
                return `<tr><td class="font-mono text-slate-300">${item.ip}</td><td class="text-right"><span class="number-cell">${item.total.toLocaleString()}</span></td><td class="text-right">${actionBtn}</td></tr>`}).join('');
        }
        function generateBlockedRows(data) {
            if(data.length === 0) return `<tr><td colspan="2" class="text-center text-slate-500 py-4">No IPs blocked.</td></tr>`;
            return data.map(item => `<tr><td class="font-mono text-red-300">${item.ip}</td><td class="text-right"><button onclick="performAction('unblock', '${item.ip}')" class="btn btn-success text-xs py-1"><i class="fa-solid fa-unlock"></i></button></td></tr>`).join('');
        }
        function generateLogRows(data) {
            return data.map(item => {
                let timeStr = item.created_at || '';
                if(timeStr.includes('T')) timeStr = new Date(timeStr).toLocaleTimeString([], {hour12: false});
                else if (timeStr.length > 10) timeStr = timeStr.substring(11, 19);
                return `<tr><td class="text-slate-400 text-xs">${timeStr}</td><td><span class="badge badge-method">${item.method}</span></td><td class="text-slate-300 truncate max-w-[200px]" title="${item.url}">${item.url}</td><td class="font-mono text-xs text-slate-400">${item.ip}</td><td><span class="badge badge-status">${item.status || 200}</span></td></tr>`
            }).join('');
        }
        async function fetchDashboardData() {
            try {
                const response = await fetch('/admincp/api/data');
                const data = await response.json();
                blockedIpsList = data.blocked.map(b => b.ip);
                document.getElementById('top-api-body').innerHTML = generateApiRows(data.topApi);
                document.getElementById('top-ip-body').innerHTML = generateIpRows(data.topIp);
                document.getElementById('blocked-body').innerHTML = generateBlockedRows(data.blocked);
                document.getElementById('logs-body').innerHTML = generateLogRows(data.logs);
                document.getElementById('status-indicator').innerText = "Connected (Live)";
                document.getElementById('status-indicator').className = "text-xs text-emerald-400 font-medium";
            } catch (error) {
                document.getElementById('status-indicator').innerText = "Connection Error";
                document.getElementById('status-indicator').className = "text-xs text-red-500 font-medium pulse";
            }
        }
        async function performAction(action, ip) {
            try {
                const response = await fetch(`/admincp/${action}/${ip}`);
                const result = await response.json();
                if (result.status) { showToast(result.message, 'success'); fetchDashboardData(); }
            } catch (error) { showToast("Request failed", 'error'); }
        }
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-${type==='success'?'check':'exclamation'} text-${type==='success'?'green':'red'}-500"></i> <div><p class="font-medium">${message}</p></div>`;
            container.appendChild(toast);
            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3000);
        }
        document.addEventListener('DOMContentLoaded', () => { fetchDashboardData(); setInterval(fetchDashboardData, 3000); });
    </script>
    @endif

</body>
</html>
