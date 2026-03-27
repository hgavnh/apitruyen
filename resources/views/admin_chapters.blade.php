@extends('admin_layout')

@section('title', 'Quản lý chương')

@section('header_title', 'Danh sách chương: ' . $novel->title)

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <a href="/admincp/novels" class="btn bg-slate-700 hover:bg-slate-600">
            <i class="fa-solid fa-arrow-left"></i> Quay lại
        </a>
        <button onclick="document.getElementById('add-chapter-form').classList.toggle('hidden')" class="btn btn-primary">
            <i class="fa-solid fa-plus-circle"></i> Thêm chương mới
        </button>
    </div>

    <!-- Add Chapter Form (Hidden by default) -->
    <div id="add-chapter-form" class="card bg-slate-800 border-none hidden">
        <div class="card-header border-slate-700">
            <h2 class="card-title text-blue-400"><i class="fa-solid fa-pen-to-square"></i> Đăng chương mới</h2>
        </div>
        <div class="p-6">
            <form action="/admincp/novels/{{ $novel->id }}/chapters/store" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Tiêu đề chương</label>
                    <input type="text" name="title" class="form-input" required placeholder="Ví dụ: Chương 1: Sự khởi đầu">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-semibold text-slate-400">Nội dung chương</label>
                    <textarea name="content" id="content-add" class="form-input min-h-[150px]" required placeholder="Nhập nội dung chương truyện tại đây..." oninput="updatePreview('add')"></textarea>
                </div>
                <!-- Preview area -->
                <div class="space-y-2">
                    <label class="text-[10px] uppercase font-bold text-slate-500">Xem trước hình ảnh</label>
                    <div id="preview-add" class="p-4 bg-slate-900 rounded border border-slate-700 min-h-[100px] max-h-[500px] overflow-y-auto">
                        <span class="text-slate-600 text-xs italic">Hình ảnh sẽ hiển thị tại đây...</span>
                    </div>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="document.getElementById('add-chapter-form').classList.add('hidden')" class="btn bg-slate-700">Hủy</button>
                    <button type="submit" class="btn btn-primary px-8">Lưu chương</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card bg-slate-800 border-none">
        <div class="table-container max-h-none">
            <table>
                <thead>
                    <tr>
                        <th class="w-20 text-center">ID</th>
                        <th>Tiêu đề chương</th>
                        <th class="w-48">Ngày cập nhật</th>
                        <th class="text-right w-32">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($chapters as $chapter)
                    <tr class="chapter-row-{{ $chapter->id }} hover:bg-slate-700/20 transition-all">
                        <td class="text-slate-500 text-center">#{{ $chapter->id }}</td>
                        <td class="font-medium text-slate-200">{{ $chapter->title }}</td>
                        <td class="text-xs text-slate-500">{{ $chapter->created_at ?? 'N/A' }}</td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-2 p-2">
                                <button onclick="openEditModal({{ $chapter->id }})" class="btn bg-slate-700 text-slate-300 hover:text-white text-xs py-1.5 px-3 border border-slate-600/50" title="Sửa chương">
                                    <i class="fa-solid fa-edit"></i>
                                </button>
                                <a href="/admincp/chapters/delete/{{ $chapter->id }}" class="btn btn-danger text-xs py-1.5 px-3" onclick="return confirm('Bạn có chắc chắn muốn xóa chương này?')" title="Xóa chương">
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
            {{ $chapters->links() }}
        </div>
    </div>
</div>

<!-- SINGLE EDIT MODAL (Optimized) -->
<div id="edit-modal" class="fixed inset-0 z-50 flex items-center justify-center hidden p-4 bg-slate-950/80 backdrop-blur-sm">
    <div class="card bg-slate-800 border-slate-700 w-full max-w-4xl max-h-[90vh] flex flex-col shadow-2xl">
        <div class="card-header border-slate-700 flex justify-between items-center bg-slate-800/50">
            <h2 class="card-title text-blue-400"><i class="fa-solid fa-pen-to-square"></i> Chỉnh sửa chương <span id="modal-chapter-id" class="text-slate-500"></span></h2>
            <button onclick="closeEditModal()" class="text-slate-400 hover:text-white transition-colors"><i class="fa-solid fa-xmark text-xl"></i></button>
        </div>
        <div class="p-6 overflow-y-auto flex-1">
            <form id="edit-form" action="" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1">
                    <label class="text-[10px] uppercase font-bold text-slate-500">Tiêu đề chương</label>
                    <input type="text" name="title" id="edit-title" class="form-input" required>
                </div>
                <div class="space-y-1">
                    <label class="text-[10px] uppercase font-bold text-slate-500">Nội dung chương (Tốc độ load cực nhanh)</label>
                    <textarea name="content" id="edit-content" class="form-input min-h-[250px] font-mono text-sm" required oninput="updatePreview('edit')"></textarea>
                </div>
                <!-- Preview area -->
                <div class="space-y-1">
                    <label class="text-[10px] uppercase font-bold text-slate-500">Xem trước hình ảnh (Chỉ tải ảnh khi bạn đang sửa)</label>
                    <div id="preview-edit" class="p-4 bg-slate-900 rounded border border-slate-700 min-h-[100px] max-h-[400px] overflow-y-auto">
                        <span class="text-slate-600 text-xs italic">Hình ảnh sẽ hiển thị tại đây...</span>
                    </div>
                </div>
                <div class="flex justify-end gap-4 pt-4 border-t border-slate-700">
                    <button type="button" onclick="closeEditModal()" class="btn bg-slate-600 px-6">Hủy</button>
                    <button type="submit" class="btn btn-primary px-10">Cập nhật chương</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    function openEditModal(chapterId) {
        const modal = document.getElementById('edit-modal');
        const form = document.getElementById('edit-form');
        const titleInput = document.getElementById('edit-title');
        const contentInput = document.getElementById('edit-content');
        const previewDiv = document.getElementById('preview-edit');
        const idSpan = document.getElementById('modal-chapter-id');

        // Reset & Show loading state
        idSpan.innerText = `#${chapterId} (Đang tải...)`;
        titleInput.value = "";
        contentInput.value = "";
        previewDiv.innerHTML = '<div class="flex items-center justify-center p-10"><i class="fa-solid fa-circle-notch fa-spin text-blue-500 text-2xl mr-3"></i> Đang lấy dữ liệu...</div>';
        form.action = `/admincp/chapters/update/${chapterId}`;
        
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden'); // Prevent background scroll

        // Fetch Data via AJAX
        fetch(`/admincp/chapters/get/${chapterId}`)
            .then(response => response.json())
            .then(data => {
                idSpan.innerText = `#${chapterId}`;
                titleInput.value = data.title;
                contentInput.value = data.content;
                previewDiv.innerHTML = data.content; // Render images ONLY NOW
            })
            .catch(err => {
                console.error(err);
                alert('Lỗi: Không thể tải nội dung chương!');
                closeEditModal();
            });
    }

    function closeEditModal() {
        document.getElementById('edit-modal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function updatePreview(type) {
        const content = document.getElementById(type === 'add' ? 'content-add' : 'edit-content').value;
        const preview = document.getElementById(type === 'add' ? 'preview-add' : 'preview-edit');
        if (content.trim() === "") {
            preview.innerHTML = '<span class="text-slate-600 text-xs italic">Hình ảnh sẽ hiển thị tại đây...</span>';
        } else {
            preview.innerHTML = content;
        }
    }
</script>
@endsection
