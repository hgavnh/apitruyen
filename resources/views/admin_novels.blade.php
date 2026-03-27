@extends('admin_layout')

@section('title', 'Quản lý truyện')

@section('header_title', 'Danh sách truyện')

@section('content')
<div class="space-y-6">
    <!-- Add Novel Form -->
    <div class="card bg-slate-800 border-none">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-blue-400"><i class="fa-solid fa-plus-circle"></i> Đăng truyện mới</h2>
        </div>
        <div class="p-6">
            <form action="/admincp/novels/store" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Tiêu đề truyện</label>
                    <input type="text" name="title" class="form-input" required placeholder="Nhập tiêu đề...">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Tác giả</label>
                    <input type="text" name="author" class="form-input" required placeholder="Nhập tên tác giả...">
                </div>
                <div class="space-y-2 md:col-span-2">
                    <label class="text-xs font-semibold text-slate-400">Mô tả ngắn</label>
                    <textarea name="description" class="form-input h-24" placeholder="Nhập nội dung mô tả..."></textarea>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Link ảnh bìa (Thumbnail)</label>
                    <input type="text" name="img" class="form-input" placeholder="https://...">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Link ảnh phông (Cover)</label>
                    <input type="text" name="cover" class="form-input" placeholder="https://...">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="space-y-2">
                        <label class="text-xs font-semibold text-slate-400">Trạng thái</label>
                        <select name="status" class="form-input">
                            <option value="1">Đang tiến hành</option>
                            <option value="2">Hoàn thành</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-semibold text-slate-400">Loại</label>
                        <select name="type" class="form-input">
                            <option value="1">Truyện chữ</option>
                            <option value="2">Truyện tranh</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="btn btn-primary w-full py-2.5">
                            <i class="fa-solid fa-save"></i> Lưu truyện
                        </button>
                    </div>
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
                        <th>Banner</th>
                        <th>Ảnh</th>
                        <th>Tiêu đề</th>
                        <th>Tác giả</th>
                        <th>Ngày tạo</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($novels as $novel)
                    <tr>
                        <td class="text-slate-500">#{{ $novel->id }}</td>
                        <td><img src="{{ Str::startsWith($novel->img, 'http') ? $novel->img : env('APP_IMAGE').$novel->img }}" class="w-10 h-14 object-cover rounded shadow" onerror="this.src='https://placehold.co/100x140?text=No+Img'"></td>
                        <td><img src="{{ Str::startsWith($novel->cover, 'http') ? $novel->cover : env('APP_IMAGE').$novel->cover }}" class="w-10 h-14 object-cover rounded shadow" onerror="this.src='https://placehold.co/100x140?text=No+Img'"></td>
                        <td class="font-semibold text-slate-200">{{ $novel->title }}</td>
                        <td class="text-slate-400">{{ $novel->author }}</td>
                        <td class="text-xs text-slate-500">{{ $novel->created_at }}</td>
                        <td class="text-right flex items-center justify-end gap-2 p-4">
                            <a href="/admincp/novels/{{ $novel->id }}/chapters" class="btn btn-primary text-xs py-1 px-2" title="Xem danh sách chương">
                                <i class="fa-solid fa-list-ul"></i> Chương
                            </a>
                            <a href="/admincp/novels/delete/{{ $novel->id }}" class="btn btn-danger text-xs py-1 px-2" onclick="return confirm('Bạn có chắc chắn muốn xóa truyện này?')" title="Xóa truyện">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </td>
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
@endsection
