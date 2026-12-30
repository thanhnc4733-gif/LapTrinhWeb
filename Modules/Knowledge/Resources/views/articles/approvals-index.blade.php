@extends('layout')
@section('title', 'Phê duyệt bài tri thức | Knowledge')
@section('content')
@php
    $decisionLabels = [
        'pending' => ['Chờ duyệt', 'bg-amber-100 text-amber-800'],
        'approved' => ['Đã duyệt', 'bg-green-100 text-green-800'],
        'rejected' => ['Từ chối', 'bg-red-100 text-red-800'],
        'cancelled' => ['Đã hủy', 'bg-slate-200 text-slate-700'],
    ];
@endphp
<div class="max-w-5xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a class="text-sm text-indigo-700" href="{{ route('knowledge.articles.index') }}">← Danh sách bài tri thức</a>
            <h1 class="text-2xl font-bold mt-2">Quản lý phê duyệt &amp; công bố</h1>
            <p class="text-sm text-slate-600 mt-1">
                @if($canReview || $canPublish)
                    Theo dõi các yêu cầu gửi duyệt theo đúng phiên bản snapshot và thực hiện phê duyệt / công bố.
                @else
                    Danh sách các yêu cầu phê duyệt do bạn gửi lên.
                @endif
            </p>
        </div>
    </div>

    @if(session('approval_notice'))
        <p role="status" class="bg-green-50 text-green-800 p-3 rounded-lg my-4">{{ session('approval_notice') }}</p>
    @endif

    <div class="flex flex-wrap gap-2 mt-6">
        @foreach(['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'cancelled' => 'Đã hủy', 'all' => 'Tất cả'] as $key => $label)
            <a href="{{ route('knowledge.approvals.index', ['status' => $key]) }}"
               class="px-4 py-2 rounded-lg text-sm font-medium {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="mt-6 bg-white border border-slate-200 rounded-xl overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600">
                    <th class="py-3 px-4">Yêu cầu</th>
                    <th class="py-3 px-4">Bài viết &amp; Phiên bản</th>
                    <th class="py-3 px-4">Người gửi</th>
                    <th class="py-3 px-4">Người duyệt</th>
                    <th class="py-3 px-4">Trạng thái</th>
                    <th class="py-3 px-4 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($approvals as $item)
                    @php
                        [$badgeText, $badgeClass] = $decisionLabels[$item->decision] ?? [$item->decision, 'bg-slate-100 text-slate-700'];
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="py-3 px-4 font-medium text-slate-700">#{{ $item->id }}</td>
                        <td class="py-3 px-4">
                            <div class="font-semibold text-slate-900 break-words">{{ $item->version_title }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Bài #{{ $item->article_id }} · Phiên bản v{{ $item->version_number }} · Trạng thái bản: {{ $item->version_status }}
                            </div>
                        </td>
                        <td class="py-3 px-4 text-slate-700">{{ $item->submitter_name ?? ('User #'.$item->submitted_by) }}</td>
                        <td class="py-3 px-4 text-slate-700">{{ $item->reviewer_name ?? '—' }}</td>
                        <td class="py-3 px-4">
                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-medium {{ $badgeClass }}">
                                {{ $badgeText }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap space-x-3">
                            <a class="text-indigo-700 font-medium hover:underline"
                               href="{{ route('knowledge.approvals.show', ['approval' => $item->id]) }}">
                                Xem duyệt
                            </a>
                            <a class="text-slate-600 hover:underline"
                               href="{{ route('knowledge.versions.index', ['id' => $item->article_id]) }}">
                                Phiên bản
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 px-4 text-center text-slate-500">
                            Không có yêu cầu phê duyệt nào ở trạng thái này.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $approvals->links() }}
    </div>
</div>
@endsection