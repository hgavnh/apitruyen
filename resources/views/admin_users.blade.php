@extends('admin_layout')

@section('title', 'Quản lý thành viên')

@section('header_title', 'Danh sách thành viên')

@section('content')
<div class="space-y-6">
    <!-- Add Member Form -->
    <div class="card bg-slate-800 border-none">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-blue-400"><i class="fa-solid fa-user-plus"></i> Thêm thành viên mới</h2>
        </div>
        <div class="p-6">
            <form action="/admincp/users/store" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @csrf
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Username</label>
                    <input type="text" name="username" class="form-input" required placeholder="Tên đăng nhập...">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Mật khẩu</label>
                    <input type="password" name="password" class="form-input" required placeholder="********">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Tên hiển thị</label>
                    <input type="text" name="display_name" class="form-input" required placeholder="Ví dụ: Nguyễn Văn A">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Số dư Xu</label>
                    <input type="number" name="xu" class="form-input" value="0" min="0">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Số dư Point</label>
                    <input type="number" name="point" class="form-input" value="0" min="0">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Số dư Tem</label>
                    <input type="number" name="tem" class="form-input" value="0" min="0">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Border (Khung)</label>
                    <input type="number" name="border" class="form-input" value="0" min="0" max="6">
                </div>
                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="btn btn-primary px-8">
                        <i class="fa-solid fa-save"></i> Tạo tài khoản
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Member List -->
    <div class="card bg-slate-800 border-none">
        <div class="table-container max-h-none">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên hiển thị / Username</th>
                        <th>Số dư (Xu/Point/Tem)</th>
                        <th>Ngày tham gia</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr class="user-row-{{ $user->id }}">
                        <td class="text-slate-500">#{{ $user->id }}</td>
                        <td>
                            <div class="font-semibold text-slate-200">{{ $user->display_name }}</div>
                            <div class="text-xs text-slate-500">@ {{ $user->username }}</div>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <span class="badge bg-yellow-500/10 text-yellow-500 border border-yellow-500/20">
                                    <i class="fa-solid fa-coins"></i> {{ number_format($user->xu ?? 0) }} Xu
                                </span>
                                <span class="badge bg-blue-500/10 text-blue-500 border border-blue-500/20">
                                    <i class="fa-solid fa-star"></i> {{ number_format($user->point ?? 0) }} P
                                </span>
                                <span class="badge bg-purple-500/10 text-purple-500 border border-purple-500/20">
                                    <i class="fa-solid fa-ticket"></i> {{ number_format($user->tem ?? 0) }} Tem
                                </span>
                            </div>
                        </td>
                        <td class="text-xs text-slate-500">{{ $user->created_at }}</td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-2">
                                @if($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture())
                                    <span class="badge bg-red-500/10 text-red-400 border border-red-500/20" title="Lý do: {{ $user->ban_reason }}">
                                        <i class="fa-solid fa-user-slash"></i> Đang bị khóa
                                    </span>
                                    <a href="/admincp/users/unban/{{ $user->id }}" class="btn bg-emerald-500/10 text-emerald-500 border border-emerald-500/20 text-xs py-1 px-2" title="Mở khóa">
                                        <i class="fa-solid fa-unlock"></i>
                                    </a>
                                @endif
                                <button onclick="toggleEdit({{ $user->id }})" class="btn bg-slate-700 text-slate-300 hover:text-white text-xs py-1 px-2" title="Chỉnh sửa / Khóa">
                                    <i class="fa-solid fa-edit"></i>
                                </button>
                                <a href="/admincp/users/delete/{{ $user->id }}" class="btn btn-danger text-xs py-1 px-2" onclick="return confirm('Bạn có chắc chắn muốn xóa thành viên này?')" title="Xóa">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <!-- Edit form row (hidden by default) -->
                    <tr id="edit-row-{{ $user->id }}" class="hidden bg-slate-700/30">
                        <td colspan="5" class="p-6">
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                <!-- Update Info Form -->
                                <form action="/admincp/users/update/{{ $user->id }}" method="POST" class="space-y-4">
                                    @csrf
                                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Cập nhật thông tin</h3>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Tên hiển thị</label>
                                            <input type="text" name="display_name" class="form-input text-sm" value="{{ $user->display_name }}" required>
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Mật khẩu mới</label>
                                            <input type="password" name="password" class="form-input text-sm" placeholder="********">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Xu</label>
                                            <input type="number" name="xu" class="form-input text-sm" value="{{ $user->xu ?? 0 }}">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Point</label>
                                            <input type="number" name="point" class="form-input text-sm" value="{{ $user->point ?? 0 }}">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Tem</label>
                                            <input type="number" name="tem" class="form-input text-sm" value="{{ $user->tem ?? 0 }}">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Border (Khung 0-6)</label>
                                            <input type="number" name="border" class="form-input text-sm" value="{{ $user->border ?? 0 }}" min="0" max="6">
                                        </div>
                                    </div>
                                    <div class="flex gap-2 pt-2">
                                        <button type="submit" class="btn btn-primary text-xs py-2">
                                            <i class="fa-solid fa-check"></i> Lưu thay đổi
                                        </button>
                                        <button type="button" onclick="toggleEdit({{ $user->id }})" class="btn bg-slate-600 text-xs py-2">Hủy</button>
                                    </div>
                                </form>

                                <!-- Ban Form -->
                                <form action="/admincp/users/ban/{{ $user->id }}" method="POST" class="space-y-4 border-l border-slate-700 pl-8">
                                    @csrf
                                    <h3 class="text-sm font-bold text-red-400 uppercase tracking-wider mb-2">Khóa tài khoản</h3>
                                    @if($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture())
                                        <div class="p-3 bg-red-500/10 border border-red-500/20 rounded-lg text-xs text-red-400 mb-4">
                                            Tài khoản đang bị khóa đến: <span class="font-bold">{{ $user->banned_until }}</span>
                                            <br>Lý do: {{ $user->ban_reason }}
                                        </div>
                                    @endif
                                    <div class="space-y-3">
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Thời hạn khóa</label>
                                            <select name="duration" class="form-input text-sm" onchange="toggleCustomHours(this, {{ $user->id }})">
                                                <option value="7days">7 Ngày</option>
                                                <option value="permanent">Vĩnh viễn</option>
                                                <option value="custom">Tùy chọn số giờ</option>
                                            </select>
                                        </div>
                                        <div id="custom-hours-{{ $user->id }}" class="space-y-1 hidden">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Số giờ khóa</label>
                                            <input type="number" name="custom_hours" class="form-input text-sm" placeholder="Nhập số giờ...">
                                        </div>
                                        <div class="space-y-1">
                                            <label class="text-[10px] uppercase font-bold text-slate-500">Lý do khóa</label>
                                            <input type="text" name="reason" class="form-input text-sm" placeholder="Vi phạm comment, spam...">
                                        </div>
                                        <button type="submit" class="btn btn-danger w-full justify-center py-2" onclick="return confirm('Xác nhận khóa tài khoản này?')">
                                            <i class="fa-solid fa-user-lock"></i> Thực hiện khóa
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-700">
            {{ $users->links() }}
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function toggleEdit(userId) {
        const row = document.getElementById(`edit-row-${userId}`);
        if (row.classList.contains('hidden')) {
            // Close other open edit rows first (optional but cleaner)
            document.querySelectorAll('[id^="edit-row-"]').forEach(r => r.classList.add('hidden'));
            row.classList.remove('hidden');
        } else {
            row.classList.add('hidden');
        }
    }

    function toggleCustomHours(select, userId) {
        const customDiv = document.getElementById(`custom-hours-${userId}`);
        if (select.value === 'custom') {
            customDiv.classList.remove('hidden');
        } else {
            customDiv.classList.add('hidden');
        }
    }
</script>
@endsection
