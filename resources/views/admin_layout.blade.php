<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') - App Truyen</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { background-color: #0f172a; color: #f8fafc; font-family: 'Inter', sans-serif; }
        .card { background-color: #1e293b; border: 1px solid #334155; border-radius: 0.75rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); overflow: hidden; display: flex; flex-direction: column; height: 100%; }
        .card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid #334155; background-color: rgba(15, 23, 42, 0.3); display: flex; align-items: center; justify-content: space-between; }
        .card-title { font-size: 1.125rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; }
        .table-container { flex-grow: 1; overflow-x: auto; overflow-y: auto; max-height: 600px; width: 100%; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #1e293b; }
        ::-webkit-scrollbar-thumb { background: #475569; border-radius: 10px; }
        table { width: 100%; text-align: left; border-collapse: collapse; min-width: 600px; }
        th { background-color: #0f172a; color: #94a3b8; font-weight: 500; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.05em; padding: 0.75rem 1.25rem; position: sticky; top: 0; z-index: 10; }
        td { padding: 0.875rem 1.25rem; border-bottom: 1px solid #334155; font-size: 0.875rem; }
        tr:hover td { background-color: rgba(255, 255, 255, 0.02); }
        .sidebar-link { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1.25rem; border-radius: 0.5rem; color: #94a3b8; transition: all 0.2s; font-weight: 500; }
        .sidebar-link:hover, .sidebar-link.active { color: #f8fafc; background-color: #334155; }
        .sidebar-link.active { background-color: #3b82f6; color: white; }
        .badge { padding: 0.25rem 0.625rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; }
        .badge-method { background-color: rgba(56, 189, 248, 0.1); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.2); }
        .badge-status { background-color: rgba(74, 222, 128, 0.1); color: #4ade80; border: 1px solid rgba(74, 222, 128, 0.2); }
        .btn { padding: 0.5rem 1rem; border-radius: 0.375rem; font-size: 0.875rem; font-weight: 600; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 0.375rem; }
        .btn-primary { background-color: #3b82f6; color: white; }
        .btn-primary:hover { background-color: #2563eb; }
        .btn-danger { background-color: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-danger:hover { background-color: #ef4444; color: white; }
        .form-input { background-color: #0f172a; border: 1px solid #334155; color: white; border-radius: 0.5rem; padding: 0.625rem 1rem; width: 100%; }
        .form-input:focus { border-color: #3b82f6; outline: none; }
        #toast-container { position: fixed; bottom: 20px; right: 20px; z-index: 60; }
        .toast { background-color: #1e293b; border-left: 4px solid #3b82f6; color: white; padding: 1rem; border-radius: 0.375rem; margin-top: 0.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); display: flex; align-items: center; gap: 0.75rem; min-width: 250px; transform: translateX(120%); transition: transform 0.3s ease-in-out; }
        .toast.show { transform: translateX(0); }
        
        /* Mobile Responsive adjustments */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); position: fixed; z-index: 50; height: 100%; box-shadow: 20px 0 30px rgba(0,0,0,0.5); }
            body.sidebar-open .sidebar { transform: translateX(0); }
            body.sidebar-open .sidebar-overlay { display: block; }
        }
    </style>
    @yield('styles')
</head>
<body class="h-screen flex flex-col lg:flex-row overflow-hidden">

    <div class="sidebar-overlay fixed inset-0 bg-black/60 z-40 hidden" onclick="toggleSidebar()"></div>

    @php $cTab = $tab ?? 'analytics'; @endphp

    <!-- Sidebar -->
    <aside class="sidebar w-64 bg-slate-800 border-r border-slate-700 flex flex-col shrink-0 transition-transform duration-300">
        <div class="p-6 flex items-center justify-between">
            <h1 class="text-xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-emerald-400 flex items-center gap-2">
                <i class="fa-solid fa-rocket text-blue-400"></i> Admin Panel
            </h1>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        
        <nav class="flex-1 px-4 space-y-2 overflow-y-auto">
            <a href="/admincp" class="sidebar-link {{ $cTab == 'analytics' ? 'active' : '' }}">
                <i class="fa-solid fa-chart-line w-5"></i> Dashboard
            </a>
            <a href="/admincp/novels" class="sidebar-link {{ $cTab == 'novels' || $cTab == 'chapters' ? 'active' : '' }}">
                <i class="fa-solid fa-book w-5"></i> Quản lý truyện
            </a>
            <a href="/admincp/notifications" class="sidebar-link {{ $cTab == 'notifications' ? 'active' : '' }}">
                <i class="fa-solid fa-bell w-5"></i> Thông báo
            </a>
            <a href="/admincp/reports" class="sidebar-link {{ $cTab == 'reports' ? 'active' : '' }}">
                <i class="fa-solid fa-bug w-5"></i> Báo cáo lỗi
            </a>
            <a href="/admincp/users" class="sidebar-link {{ $cTab == 'users' ? 'active' : '' }}">
                <i class="fa-solid fa-users w-5"></i> Thành viên
            </a>
            <a href="/admincp/comments" class="sidebar-link {{ $cTab == 'comments' ? 'active' : '' }}">
                <i class="fa-solid fa-comments w-5"></i> Bình luận
            </a>
            <a href="/admincp/cultivation" class="sidebar-link {{ $cTab == 'cultivation' ? 'active' : '' }}">
                <i class="fa-solid fa-mountain w-5"></i> Tu vi
            </a>
            <a href="/admincp/versions" class="sidebar-link {{ $cTab == 'versions' ? 'active' : '' }}">
                <i class="fa-solid fa-code-branch w-5"></i> Phiên bản
            </a>
            <a href="/admincp/ads" class="sidebar-link {{ $cTab == 'ads' ? 'active' : '' }}">
                <i class="fa-solid fa-rectangle-ad w-5"></i> Quản lý quảng cáo
            </a>
            <a href="/admincp/crawler" class="sidebar-link {{ $cTab == 'crawler' ? 'active' : '' }}">
                <i class="fa-solid fa-spider w-5"></i> Crawler
            </a>
            <a href="/admincp/cache" class="sidebar-link {{ $cTab == 'cache' ? 'active' : '' }}">
                <i class="fa-solid fa-database w-5"></i> Cache Manager
            </a>
        </nav>

        <div class="p-4 border-t border-slate-700">
            <div class="flex items-center gap-3 mb-4 px-2">
                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-xs font-bold shrink-0">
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
    <main class="flex-1 flex flex-col min-w-0 overflow-hidden bg-slate-900">
        <header class="h-16 border-b border-slate-700 bg-slate-800/50 flex items-center justify-between px-4 lg:px-8 shrink-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden text-slate-300 hover:text-white p-2">
                    <i class="fa-solid fa-bars-staggered text-xl"></i>
                </button>
                <h2 class="text-lg font-semibold truncate">@yield('header_title')</h2>
            </div>
            <div class="flex items-center gap-2">
                @yield('header_right')
            </div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 lg:p-8">
            @if(session('success'))
            <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
            </div>
            @endif
            @if(session('error'))
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
            </div>
            @endif

            @yield('content')
        </div>
    </main>

    <div id="toast-container"></div>

    <script>
        function toggleSidebar() {
            document.body.classList.toggle('sidebar-open');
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
    </script>
    @yield('scripts')
</body>
</html>
