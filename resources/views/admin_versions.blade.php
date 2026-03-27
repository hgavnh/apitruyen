@extends('admin_layout')

@section('title', 'Quản lý Phiên bản')

@section('header_title', 'Danh sách phiên bản App')

@section('content')
<div class="space-y-6">
    <!-- Add Version Form -->
    <div class="card bg-slate-800 border-none">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-blue-400"><i class="fa-solid fa-upload"></i> Phát hành phiên bản mới</h2>
        </div>
        <div class="p-6">
            <form action="/admincp/versions/store" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                @csrf
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Số phiên bản (Version)</label>
                    <input type="text" name="version" class="form-input" required placeholder="Ví dụ: 1.0.5">
                </div>
                <div class="space-y-2 md:col-span-2">
                    <label class="text-xs font-semibold text-slate-400">URL Tải về (APK/Update)</label>
                    <input type="text" name="url" class="form-input" required placeholder="https://example.com/app.apk">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Bắt buộc cập nhật?</label>
                    <select name="is_update" class="form-input">
                        <option value="0">Không (Gợi ý)</option>
                        <option value="1">Có (Bắt buộc)</option>
                    </select>
                </div>
                <div class="md:col-span-4 flex justify-end">
                    <button type="submit" class="btn btn-primary px-8">
                        <i class="fa-solid fa-paper-plane"></i> Phát hành
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Versions List -->
    <div class="card bg-slate-800 border-none">
        <div class="table-container max-h-none">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Phiên bản</th>
                        <th>URL Tải về</th>
                        <th>Trạng thái</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($versions as $v)
                    <tr>
                        <td class="text-slate-500">#{{ $v->id }}</td>
                        <td class="font-bold text-white">{{ $v->version }}</td>
                        <td class="text-slate-400 text-xs truncate max-w-xs">{{ $v->url }}</td>
                        <td>
                            @if($v->is_update)
                            <span class="badge bg-red-500/10 text-red-400 border border-red-500/20">Bắt buộc</span>
                            @else
                            <span class="badge bg-slate-500/10 text-slate-400 border border-slate-500/20">Không bắt buộc</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="toggleEdit({{ $v->id }})" class="btn bg-slate-700 text-slate-300 hover:text-white text-xs py-1 px-2">
                                    <i class="fa-solid fa-edit"></i>
                                </button>
                                <a href="/admincp/versions/delete/{{ $v->id }}" class="btn btn-danger text-xs py-1 px-2" onclick="return confirm('Xóa phiên bản này?')">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <!-- Edit Row -->
                    <tr id="edit-row-{{ $v->id }}" class="hidden bg-slate-700/30">
                        <td colspan="5" class="p-6">
                            <form action="/admincp/versions/update/{{ $v->id }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                                @csrf
                                <div class="space-y-1">
                                    <label class="text-[10px] uppercase font-bold text-slate-500">Version</label>
                                    <input type="text" name="version" class="form-input text-sm" value="{{ $v->version }}" required>
                                </div>
                                <div class="space-y-1 md:col-span-2">
                                    <label class="text-[10px] uppercase font-bold text-slate-500">URL</label>
                                    <input type="text" name="url" class="form-input text-sm" value="{{ $v->url }}" required>
                                </div>
                                <div class="space-y-1">
                                    <label class="text-[10px] uppercase font-bold text-slate-500">Bắt buộc?</label>
                                    <select name="is_update" class="form-input text-sm">
                                        <option value="0" {{ $v->is_update == 0 ? 'selected' : '' }}>Không</option>
                                        <option value="1" {{ $v->is_update == 1 ? 'selected' : '' }}>Có</option>
                                    </select>
                                </div>
                                <div class="md:col-span-4 flex justify-end gap-2">
                                    <button type="submit" class="btn btn-primary text-xs py-2">Lưu thay đổi</button>
                                    <button type="button" onclick="toggleEdit({{ $v->id }})" class="btn bg-slate-600 text-xs py-2">Hủy</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function toggleEdit(id) {
        const row = document.getElementById(`edit-row-${id}`);
        row.classList.toggle('hidden');
    }
</script>
@endsection
