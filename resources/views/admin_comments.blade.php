@extends('admin_layout')

@section('title', 'Quản lý bình luận')

@section('header_title', 'Danh sách bình luận')

@section('content')
<div class="card bg-slate-800 border-none">
    <div class="table-container max-h-none">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Người gửi</th>
                    <th>Truyện</th>
                    <th>Nội dung</th>
                    <th>Ngày gửi</th>
                    <th class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($comments as $comment)
                <tr>
                    <td class="text-slate-500">#{{ $comment->id }}</td>
                    <td>
                        <div class="font-semibold text-slate-200">{{ $comment->display_name }}</div>
                        <div class="text-[10px] text-slate-500 italic">User ID: {{ $comment->user_id }}</div>
                    </td>
                    <td class="text-blue-400 font-medium">{{ $comment->novel_title }}</td>
                    <td class="text-slate-300 max-w-xs truncate" title="{{ $comment->content }}">
                        {{ $comment->content }}
                    </td>
                    <td class="text-xs text-slate-500">{{ $comment->created_at }}</td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="/admincp/users/quick-ban/{{ $comment->user_id }}" class="btn bg-orange-500/10 text-orange-500 border border-orange-500/20 text-xs py-1 px-2" onclick="return confirm('Khóa người dùng này 7 ngày vì vi phạm comment?')" title="Khóa nhanh 7 ngày">
                                <i class="fa-solid fa-gavel"></i>
                            </a>
                            <a href="/admincp/comments/delete/{{ $comment->id }}" class="btn btn-danger text-xs py-1 px-2" onclick="return confirm('Bạn có chắc chắn muốn xóa bình luận này?')" title="Xóa">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-700">
        {{ $comments->links() }}
    </div>
</div>
@endsection
