@extends('admin_layout')

@section('title', 'Báo cáo lỗi')

@section('header_title', 'Danh sách báo cáo lỗi')

@section('content')
<div class="card bg-slate-800 border-none">
    <div class="table-container max-h-none">
        <table>
            <thead>
                <tr>
                    <th class="w-16">ID</th>
                    <th class="w-48">Truyện</th>
                    <th class="w-32">Người báo</th>
                    <th>Nội dung lỗi</th>
                    <th class="w-32">Trạng thái</th>
                    <th class="w-48 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($reports as $report)
                <tr>
                    <td class="text-slate-500">#{{ $report->id }}</td>
                    <td class="font-medium text-blue-400 truncate max-w-[150px]" title="{{ $report->novel_title }}">{{ $report->novel_title ?? 'N/A' }}</td>
                    <td class="text-slate-300 text-xs">{{ $report->user_name ?? 'Ẩn danh' }}</td>
                    <td class="text-slate-400 text-sm whitespace-pre-wrap">{{ $report->message }}</td>
                    <td>
                        @if(($report->status ?? 0) == 1)
                            <span class="badge bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                <i class="fa-solid fa-check-double"></i> Đã xử lý
                            </span>
                        @else
                            <span class="badge bg-yellow-500/10 text-yellow-500 border border-yellow-500/20">
                                <i class="fa-solid fa-clock"></i> Chờ xử lý
                            </span>
                        @endif
                    </td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-2 px-2">
                            @if(($report->status ?? 0) == 0)
                            <a href="/admincp/reports/fixed/{{ $report->id }}" class="btn btn-primary bg-emerald-600 hover:bg-emerald-700 text-xs py-1 px-2" title="Đánh dấu đã sửa">
                                <i class="fa-solid fa-check"></i> Fix
                            </a>
                            @endif
                            <a href="/admincp/reports/delete/{{ $report->id }}" class="btn btn-danger text-xs py-1 px-2" onclick="return confirm('Bạn có chắc chắn muốn xóa báo cáo này?')" title="Xóa báo cáo">
                                <i class="fa-solid fa-trash"></i> Xóa
                            </a>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-700">
        {{ $reports->links() }}
    </div>
</div>
@endsection
