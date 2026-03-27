@extends('admin_layout')

@section('title', 'Quản lý Quảng cáo')
@section('header_title', 'Cấu hình Quảng cáo & Bộ lọc')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Form Thêm mới / Chỉnh sửa -->
    <div class="lg:col-span-1">
        <div class="card" id="form-card">
            <div class="card-header">
                <h3 class="card-title text-blue-400" id="form-title">
                    <i class="fa-solid fa-plus-circle"></i> Thêm cấu hình mới
                </h3>
            </div>
            <div class="p-6">
                <form id="ad-form" action="/admincp/ads/store" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">Loại cấu hình</label>
                        <select name="type" id="form-type" class="form-input">
                            <option value="blocked_pattern">Từ khóa chặn (Blocked Pattern)</option>
                            <option value="banner_url">Link ảnh Banner thay thế (Banner URL)</option>
                        </select>
                        <p class="text-xs text-slate-500 mt-1">* Banner URL nên chỉ có 1 cái duy nhất.</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">Giá trị (Link hoặc Từ khóa)</label>
                        <input type="text" name="value" id="form-value" class="form-input" placeholder="Ví dụ: i9.bet hoặc https://..." required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-400 mb-1">Ghi chú (Tùy chọn)</label>
                        <input type="text" name="description" id="form-description" class="form-input" placeholder="Ví dụ: Chặn banner nhà cái i9">
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary flex-1 justify-center py-3 mt-2">
                            <i class="fa-solid fa-save"></i> <span id="submit-text">Lưu cấu hình</span>
                        </button>
                        <button type="button" id="cancel-edit" class="btn btn-danger py-3 mt-2 hidden">
                            Hủy
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Danh sách hiện tại -->
    <div class="lg:col-span-2">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title text-emerald-400">
                    <i class="fa-solid fa-list-check"></i> Danh sách cấu hình hoạt động
                </h3>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Loại</th>
                            <th>Giá trị</th>
                            <th>Ghi chú</th>
                            <th class="text-right">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ads as $ad)
                        <tr>
                            <td>
                                @if($ad->type == 'banner_url')
                                    <span class="badge bg-blue-500/10 text-blue-400 border border-blue-500/20">Banner</span>
                                @else
                                    <span class="badge bg-amber-500/10 text-amber-400 border border-amber-500/20">Keyword</span>
                                @endif
                            </td>
                            <td class="max-w-xs">
                                <code class="text-xs bg-slate-900 px-2 py-1 rounded text-slate-300 break-all">
                                    {{ $ad->value }}
                                </code>
                            </td>
                            <td class="text-slate-400 italic text-xs">
                                {{ $ad->description ?? '-' }}
                            </td>
                            <td class="text-right flex justify-end gap-2">
                                <button class="btn bg-blue-500/10 text-blue-400 border border-blue-500/20 py-1 px-2 hover:bg-blue-500 hover:text-white transition-all"
                                        onclick="editAd({{ json_encode($ad) }})">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <a href="/admincp/ads/delete/{{ $ad->id }}" 
                                   class="btn btn-danger py-1 px-2"
                                   onclick="return confirm('Bạn có chắc chắn muốn xóa cấu hình này?')">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="text-center py-8 text-slate-500 italic">
                                Chưa có cấu hình nào. Hãy thêm mới để bắt đầu lọc quảng cáo.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function editAd(ad) {
        // Change form action to update
        document.getElementById('ad-form').action = '/admincp/ads/update/' + ad.id;
        
        // Fill form with data
        document.getElementById('form-type').value = ad.type;
        document.getElementById('form-value').value = ad.value;
        document.getElementById('form-description').value = ad.description || '';
        
        // Update UI
        document.getElementById('form-title').innerHTML = '<i class="fa-solid fa-pen-to-square"></i> Chỉnh sửa cấu hình';
        document.getElementById('form-card').classList.add('border-blue-500/50', 'ring-1', 'ring-blue-500/50');
        document.getElementById('submit-text').innerText = 'Cập nhật ngay';
        document.getElementById('cancel-edit').classList.remove('hidden');
        
        // Scroll to form
        document.getElementById('form-card').scrollIntoView({ behavior: 'smooth' });
    }

    document.getElementById('cancel-edit').addEventListener('click', function() {
        resetForm();
    });

    function resetForm() {
        document.getElementById('ad-form').action = '/admincp/ads/store';
        document.getElementById('ad-form').reset();
        document.getElementById('form-title').innerHTML = '<i class="fa-solid fa-plus-circle"></i> Thêm cấu hình mới';
        document.getElementById('form-card').classList.remove('border-blue-500/50', 'ring-1', 'ring-blue-500/50');
        document.getElementById('submit-text').innerText = 'Lưu cấu hình';
        document.getElementById('cancel-edit').classList.add('hidden');
    }
</script>
@endsection
