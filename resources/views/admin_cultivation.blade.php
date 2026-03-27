@extends('admin_layout')

@section('title', 'Quản lý Tu vi')

@section('header_title', 'Danh sách cấp độ tu vi')

@section('content')
<div class="space-y-6">
    <!-- Add Level Form -->
    <div class="card bg-slate-800 border-none">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-blue-400"><i class="fa-solid fa-plus-circle"></i> Thêm cấp độ mới</h2>
        </div>
        <div class="p-6">
            <form action="/admincp/cultivation/store" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                @csrf
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Tên cấp độ</label>
                    <input type="text" name="name" class="form-input" required placeholder="Ví dụ: Luyện Khí Tầng 1">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Thứ tự (Level Order)</label>
                    <input type="number" name="level_order" class="form-input" required placeholder="Ví dụ: 1">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary w-full justify-center py-2.5">
                        <i class="fa-solid fa-save"></i> Lưu cấp độ
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Levels List -->
    <div class="card bg-slate-800 border-none">
        <div class="table-container max-h-none">
            <table>
                <thead>
                    <tr>
                        <th>Thứ tự</th>
                        <th>Tên cấp độ</th>
                        <th class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($levels as $level)
                    <tr>
                        <td class="font-bold text-blue-400">{{ $level->level_order }}</td>
                        <td class="text-slate-200">{{ $level->name }}</td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="toggleEdit({{ $level->id }})" class="btn bg-slate-700 text-slate-300 hover:text-white text-xs py-1 px-2">
                                    <i class="fa-solid fa-edit"></i>
                                </button>
                                <a href="/admincp/cultivation/delete/{{ $level->id }}" class="btn btn-danger text-xs py-1 px-2" onclick="return confirm('Xóa cấp độ này?')">
                                    <i class="fa-solid fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <!-- Edit Row -->
                    <tr id="edit-row-{{ $level->id }}" class="hidden bg-slate-700/30">
                        <td colspan="3" class="p-4">
                            <form action="/admincp/cultivation/update/{{ $level->id }}" method="POST" class="flex gap-4 items-end">
                                @csrf
                                <div class="flex-1 space-y-1">
                                    <label class="text-[10px] uppercase font-bold text-slate-500">Tên cấp độ</label>
                                    <input type="text" name="name" class="form-input text-sm" value="{{ $level->name }}" required>
                                </div>
                                <div class="w-32 space-y-1">
                                    <label class="text-[10px] uppercase font-bold text-slate-500">Thứ tự</label>
                                    <input type="number" name="level_order" class="form-input text-sm" value="{{ $level->level_order }}" required>
                                </div>
                                <button type="submit" class="btn btn-primary text-xs py-2">Lưu</button>
                                <button type="button" onclick="toggleEdit({{ $level->id }})" class="btn bg-slate-600 text-xs py-2">Hủy</button>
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
