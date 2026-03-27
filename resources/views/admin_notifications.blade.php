@extends('admin_layout')

@section('title', 'Thông báo hệ thống')

@section('header_title', 'Quản lý thông báo')

@section('content')
<div class="space-y-6">
    <!-- Send Notification Form -->
    <div class="card bg-slate-800 border-none">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-emerald-400"><i class="fa-solid fa-paper-plane"></i> Gửi thông báo mới</h2>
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

    <!-- Notifications History -->
    <div class="card bg-slate-800 border-none">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-slate-400">Lịch sử thông báo</h2>
        </div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tiêu đề</th>
                        <th>Nội dung</th>
                        <th>Ngày tạo</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($notifications as $noti)
                    <tr>
                        <td class="text-slate-500">#{{ $noti->id }}</td>
                        <td class="font-medium text-slate-200">{{ $noti->title }}</td>
                        <td class="text-slate-400 truncate max-w-xs" title="{{ $noti->content }}">{{ $noti->content }}</td>
                        <td class="text-xs text-slate-500">{{ $noti->created_at }}</td>
                        <td class="text-right">
                            <a href="/admincp/notifications/delete/{{ $noti->id }}" class="btn btn-danger text-xs py-1 px-2" onclick="return confirm('Bạn có chắc chắn muốn xóa thông báo này?')">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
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
@endsection
