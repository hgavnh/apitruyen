@extends('admin_layout')

@section('title', 'Dashboard')

@section('header_title', 'Bảng điều khiển API')

@section('header_right')
<div class="flex items-center gap-3">
    <button onclick="fetchDashboardData()" class="btn btn-primary text-xs py-1.5 px-3">
        <i class="fa-solid fa-sync-alt mr-1"></i> Refresh
    </button>
    <button onclick="clearStatsCache()" class="btn bg-amber-500/10 text-amber-500 border border-amber-500/20 text-xs py-1.5 px-3 hover:bg-amber-500 hover:text-white transition-all" title="Xóa bộ đệm thống kê để tính lại">
        <i class="fa-solid fa-broom mr-1"></i> Clear Cache
    </button>
    <div class="flex items-center gap-2 bg-slate-800 px-4 py-1.5 rounded-full border border-slate-700">
        <span class="relative flex h-2 w-2">
          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
          <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
        </span>
        <span class="text-xs text-slate-300 font-medium" id="status-indicator">Live</span>
    </div>
</div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Top APIs Card -->
    <div class="card bg-slate-800 border-none">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-blue-400"><i class="fa-solid fa-chart-bar"></i> Top Endpoints</h2>
        </div>
        <div class="table-container">
            <table>
                <thead><tr><th>Endpoint URL</th><th class="text-right">Hits</th></tr></thead>
                <tbody id="top-api-body">
                    <tr><td colspan="2" class="text-center py-4 text-slate-500">Đang tải dữ liệu...</td></tr>
                </tbody>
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
    <div class="card bg-slate-800 border-none min-h-[300px]">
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
    <div class="card bg-slate-800 border-none min-h-[400px]">
        <div class="card-header border-slate-700 bg-purple-900/10 flex justify-between items-center">
            <h2 class="card-title text-purple-400"><i class="fa-solid fa-clock-rotate-left"></i> Live Traffic</h2>
            <button onclick="clearLogs()" class="btn btn-danger text-xs py-1 px-3"><i class="fa-solid fa-trash-can mr-1"></i> Clear Logs</button>
        </div>
        <div class="table-container">
            <table>
                <thead><tr><th>Time</th><th>Method</th><th>Target</th><th>IP Addr</th><th class="text-right">Hits</th><th>Status</th></tr></thead>
                <tbody id="logs-body"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let blockedIpsList = [];
    function generateApiRows(data) {
        if (!data || data.length === 0) return '<tr><td colspan="2" class="text-center py-4 text-slate-500">No data available</td></tr>';
        return data.map(item => `<tr><td class="text-slate-300 truncate max-w-xs" title="${item.url}">${item.url}</td><td class="text-right"><span class="number-cell text-emerald-400 font-bold">${item.total.toLocaleString()}</span></td></tr>`).join('');
    }
    function generateIpRows(data) {
        if (!data || data.length === 0) return '<tr><td colspan="3" class="text-center py-4 text-slate-500">No data available</td></tr>';
        return data.map(item => {
            const isBlocked = blockedIpsList.includes(item.ip);
            const actionBtn = isBlocked ? `<span class="text-xs text-red-400 font-medium"><i class="fa-solid fa-ban mr-1"></i>Blocked</span>` : `<button onclick="performAction('block', '${item.ip}')" class="btn btn-danger text-xs py-1"><i class="fa-solid fa-lock"></i></button>`;
            return `<tr><td class="font-mono text-slate-300">${item.ip}</td><td class="text-right"><span class="number-cell">${item.total.toLocaleString()}</span></td><td class="text-right">${actionBtn}</td></tr>`}).join('');
    }
    function generateBlockedRows(data) {
        if(!data || data.length === 0) return `<tr><td colspan="2" class="text-center text-slate-500 py-4">No IPs blocked.</td></tr>`;
        return data.map(item => `<tr><td class="font-mono text-red-300">${item.ip}</td><td class="text-right"><button onclick="performAction('unblock', '${item.ip}')" class="btn btn-success text-xs py-1"><i class="fa-solid fa-unlock"></i></button></td></tr>`).join('');
    }
    function generateLogRows(data) {
        if (!data || data.length === 0) return '<tr><td colspan="6" class="text-center py-4 text-slate-500">No logs available</td></tr>';
        return data.map(item => {
            let timeStr = item.updated_at || item.created_at || '';
            if(timeStr.includes('T')) timeStr = new Date(timeStr).toLocaleTimeString([], {hour12: false});
            else if (timeStr.length > 10) timeStr = timeStr.substring(11, 19);
            return `<tr><td class="text-slate-400 text-xs">${timeStr}</td><td><span class="badge badge-method">${item.method}</span></td><td class="text-slate-300 truncate max-w-[200px]" title="${item.url}">${item.url}</td><td class="font-mono text-xs text-slate-400">${item.ip}</td><td class="text-right"><span class="number-cell text-emerald-400">${item.hits || 1}</span></td><td><span class="badge badge-status">${item.status || 200}</span></td></tr>`
        }).join('');
    }
    async function fetchDashboardData() {
        try {
            const response = await fetch('/admincp/api/data');
            if (!response.ok) throw new Error('Network response was not ok');
            
            const contentType = response.headers.get("content-type");
            if (!contentType || !contentType.includes("application/json")) {
                console.error("Oops, we didn't get JSON!", response);
                throw new TypeError("Oops, we didn't get JSON!");
            }

            const data = await response.json();
            blockedIpsList = data.blocked ? data.blocked.map(b => b.ip) : [];
            
            document.getElementById('top-api-body').innerHTML = generateApiRows(data.topApi);
            document.getElementById('top-ip-body').innerHTML = generateIpRows(data.topIp);
            document.getElementById('blocked-body').innerHTML = generateBlockedRows(data.blocked);
            document.getElementById('logs-body').innerHTML = generateLogRows(data.logs);
            
            const indicator = document.getElementById('status-indicator');
            indicator.innerText = "Live";
            indicator.className = "text-xs text-emerald-400 font-medium";
        } catch (error) {
            console.error("Fetch error:", error);
            const indicator = document.getElementById('status-indicator');
            indicator.innerText = "Connection Error";
            indicator.className = "text-xs text-red-500 font-medium pulse";
        }
    }
    async function performAction(action, ip) {
        try {
            const response = await fetch(`/admincp/${action}/${ip}`);
            const result = await response.json();
            if (result.status) { showToast(result.message, 'success'); fetchDashboardData(); }
        } catch (error) { showToast("Request failed", 'error'); }
    }
    async function clearLogs() {
        if(!confirm('Are you sure you want to clear all API logs?')) return;
        try {
            const response = await fetch('/admincp/clear-api-logs');
            const result = await response.json();
            if (result.status) { showToast(result.message, 'success'); fetchDashboardData(); }
        } catch (error) { showToast("Clear failed", 'error'); }
    }

    async function clearStatsCache() {
        if(!confirm('Xóa bộ nhớ đệm thống kê? (Hệ thống sẽ tính toán lại số liệu mới nhất)')) return;
        try {
            const response = await fetch('/admincp/cache/stats', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const result = await response.json();
            if (result.status) { 
                showToast(result.message, 'success'); 
                fetchDashboardData(); 
            }
        } catch (error) { showToast("Sửa bộ đệm thất bại", 'error'); }
    }
    document.addEventListener('DOMContentLoaded', () => { 
        fetchDashboardData(); 
        // Polling every 30 seconds instead of 3
        setInterval(fetchDashboardData, 30000); 
    });
</script>
@endsection
