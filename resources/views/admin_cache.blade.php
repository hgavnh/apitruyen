@extends('admin_layout')

@section('title', 'Cache Manager')

@section('header_title')
    <i class="fa-solid fa-database text-blue-400 mr-2"></i> Cache Manager
@endsection

@section('header_right')
    <form method="POST" action="/admincp/cache/clear" onsubmit="return confirm('Xóa TOÀN BỘ game cache?')">
        @csrf
        <input type="hidden" name="key" value="all">
        <button type="submit" class="btn btn-danger">
            <i class="fa-solid fa-trash-can"></i> Xóa tất cả cache
        </button>
    </form>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Info banner --}}
    <div class="bg-blue-500/10 border border-blue-500/20 text-blue-300 px-4 py-3 rounded-lg flex items-start gap-3">
        <i class="fa-solid fa-circle-info mt-0.5"></i>
        <div class="text-sm">
            Cache đang dùng driver: <strong>{{ config('cache.default') }}</strong>.
            Khi dữ liệu game thay đổi (thêm pet species, sửa shop...), hãy clear cache tương ứng để app nhận dữ liệu mới ngay lập tức.
        </div>
    </div>

    {{-- Cache Status Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach($status as $key => $info)
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="fa-solid {{ $info['icon'] }} text-{{ $info['cached'] ? 'emerald' : 'slate' }}-400"></i>
                    {{ $info['label'] }}
                </div>
                @if($info['cached'])
                    <span class="badge badge-status">● CACHED</span>
                @else
                    <span class="badge" style="background:rgba(100,116,139,0.1);color:#64748b;border:1px solid rgba(100,116,139,0.2)">○ EMPTY</span>
                @endif
            </div>
            <div class="p-4 space-y-3 flex-1">
                <div class="text-xs text-slate-400 space-y-1">
                    <div class="flex justify-between">
                        <span>Redis key</span>
                        <code class="text-blue-300 text-xs">{{ $key }}</code>
                    </div>
                    <div class="flex justify-between">
                        <span>TTL tối đa</span>
                        <span class="text-white">{{ $info['ttl'] }}</span>
                    </div>
                    @if($info['cached'])
                    <div class="flex justify-between">
                        <span>Số bản ghi</span>
                        <span class="text-emerald-400 font-bold">{{ $info['value_count'] }}</span>
                    </div>
                    @endif
                </div>

                <form method="POST" action="/admincp/cache/clear" class="mt-auto pt-2">
                    @csrf
                    <input type="hidden" name="key" value="{{ $key }}">
                    <button type="submit"
                        class="w-full btn btn-danger text-sm justify-center {{ !$info['cached'] ? 'opacity-40 cursor-not-allowed' : '' }}"
                        {{ !$info['cached'] ? 'disabled' : '' }}>
                        <i class="fa-solid fa-rotate-right"></i> Clear cache này
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    </div>

    {{-- How to use --}}
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-lightbulb text-yellow-400"></i> Hướng dẫn</div>
        </div>
        <div class="p-5 text-sm text-slate-300 space-y-2">
            <p>• <strong class="text-white">Pet Species</strong> — clear khi thêm/sửa/xóa loài linh thú trong DB</p>
            <p>• <strong class="text-white">Game Shop</strong> — clear khi thay đổi giá hoặc thêm item/equipment mới</p>
            <p>• <strong class="text-white">Dungeons</strong> — clear khi thêm phó bản mới hoặc sửa thông tin phó bản</p>
            <p class="pt-2 text-slate-400 text-xs">Cache tự động hết hạn theo TTL, không cần clear thủ công trừ khi cần cập nhật dữ liệu ngay lập tức.</p>
        </div>
    </div>

</div>
@endsection
