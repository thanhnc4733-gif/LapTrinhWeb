@extends('layout')
@section('title', 'Chi tiết phê duyệt | Knowledge')
@section('content')
@php
    $decisionLabels = [
        'pending' => ['Đang chờ duyệt', 'bg-amber-100 text-amber-800'],
        'approved' => ['Đã phê duyệt', 'bg-green-100 text-green-800'],
        'rejected' => ['Đã từ chối', 'bg-red-100 text-red-800'],
        'cancelled' => ['Đã hủy', 'bg-slate-200 text-slate-700'],
    ];
    [$badgeText, $badgeClass] = $decisionLabels[$record->decision] ?? [$record->decision, 'bg-slate-100 text-slate-700'];
@endphp
<div class="max-w-4xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a class="text-sm text-indigo-700" href="{{ route('knowledge.approvals.index') }}">← Hàng chờ phê duyệt</a>
        <a class="text-sm text-slate-700 hover:underline" href="{{ route('knowledge.versions.index', ['id' => $article->id]) }}">
            Xem lịch sử phiên bản Bài #{{ $article->id }}
        </a>
    </div>

    @if(session('approval_notice'))
        <p role="status" class="bg-green-50 text-green-800 p-3 rounded-lg my-4">{{ session('approval_notice') }}</p>
    @endif

    @if($errors->any())
        <div role="alert" class="bg-red-50 text-red-800 p-4 rounded-lg my-4 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6 bg-slate-50 border border-slate-200 rounded-xl p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-indigo-800">
                Yêu cầu #{{ $record->id }} · Bài #{{ $article->id }} · Phiên bản v{{ $version->version_number }} · {{ $category ?? 'Chưa phân loại' }}
            </p>
            <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $badgeClass }}">{{ $badgeText }}</span>
        </div>

        <h1 class="text-2xl font-bold mt-3 break-words">{{ $version->title }}</h1>

        <div class="grid sm:grid-cols-2 gap-2 text-sm text-slate-600 mt-3">
            <p><strong>Người gửi duyệt:</strong> {{ $users[$record->submitted_by] ?? ('User #'.$record->submitted_by) }}</p>
            <p><strong>Người phê duyệt:</strong> {{ $record->reviewer_id ? ($users[$record->reviewer_id] ?? ('User #'.$record->reviewer_id)) : 'Chưa quyết định' }}</p>
            <p><strong>Trạng thái phiên bản:</strong> {{ $version->status }}</p>
            <p><strong>Thời điểm quyết định:</strong> {{ $record->decided_at ? $record->decided_at->format('d/m/Y H:i') : '—' }}</p>
        </div>

        @if($version->snapshot_hash)
            <p class="text-xs text-slate-500 mt-2 font-mono break-all">Snapshot SHA-256: {{ $version->snapshot_hash }}</p>
        @endif

        @if($record->comment)
            <div class="mt-4 bg-white border border-slate-200 rounded-lg p-3 text-sm">
                <p class="font-semibold text-slate-700">Ghi chú / Góp ý:</p>
                <p class="text-slate-700 mt-1 whitespace-pre-line">{{ $record->comment }}</p>
            </div>
        @endif
    </div>

    {{-- Nội dung phiên bản snapshot được trình duyệt --}}
    <div class="mt-6 bg-white border border-slate-200 rounded-xl p-6">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-4">Nội dung phiên bản v{{ $version->version_number }}</h2>
@include('knowledge::articles.draft-body', ['html' => $html])
    </div>

    {{-- Nguồn tham chiếu gắn với đúng phiên bản trình duyệt --}}
    <div class="mt-6 bg-white border border-slate-200 rounded-xl p-6">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500 mb-3">Nguồn tham chiếu của phiên bản v{{ $version->version_number }}</h2>
        @if(empty($sources['links']) && empty($sources['files']))
            <p class="text-sm text-amber-700">Phiên bản này chưa đính kèm liên kết hoặc tệp nguồn tham chiếu.</p>
        @else
            @if(!empty($sources['links']))
                <p class="text-sm font-medium text-slate-700">Liên kết HTTPS:</p>
                <ul class="list-disc pl-5 mt-1 space-y-1 text-sm">
                    @foreach($sources['links'] as $url)
                        <li class="break-all text-slate-700">{{ $url }}</li>
                    @endforeach
                </ul>
            @endif

            @if(!empty($sources['files']))
                <p class="text-sm font-medium text-slate-700 mt-4">Tệp đính kèm:</p>
                <ul class="list-disc pl-5 mt-1 space-y-1 text-sm">
                    @foreach($sources['files'] as $file)
                        <li>
                            <a class="text-indigo-700 hover:underline"
                               href="{{ route('knowledge.approvals.source', ['approval' => $record->id, 'source' => $file['id']]) }}">
                                {{ $file['filename'] }}
                            </a>
                            <span class="text-xs text-slate-500">({{ number_format(($file['bytes'] ?? 0) / 1024, 1) }} KiB)</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>

    {{-- Khu vực thao tác duyệt / từ chối --}}
    @if($canReview && $isSelfAuthor && $record->decision === 'pending')
        <p class="mt-6 bg-amber-50 text-amber-800 p-4 rounded-lg text-sm">
            Bạn là tác giả bài viết này nên không được phép tự phê duyệt. Hãy nhờ người duyệt khác xử lý.
        </p>
    @endif

    @if($canDecide)
        <div class="mt-6 grid md:grid-cols-2 gap-4">
            <form method="POST" action="{{ route('knowledge.approvals.approve', ['approval' => $record->id]) }}"
                  class="bg-green-50 border border-green-200 rounded-xl p-5">
                @csrf
                @if($version->snapshot_hash)
                    <input type="hidden" name="expected_snapshot_hash" value="{{ $version->snapshot_hash }}">
                @endif
                <h2 class="font-semibold text-green-900">Chấp thuận phiên bản v{{ $version->version_number }}</h2>
                <label class="block text-sm text-green-900 mt-3" for="approve_comment">Ghi chú phê duyệt (không bắt buộc)</label>
                <textarea id="approve_comment" name="comment" rows="3"
                          class="w-full mt-1 rounded-lg border border-green-300 bg-white p-2.5 text-sm"
                          placeholder="Ví dụ: Đã rà soát nội dung và nguồn tham chiếu.">{{ old('comment') }}</textarea>
                <button type="submit" class="mt-3 bg-green-600 hover:bg-green-700 text-white rounded-lg py-2.5 px-5 text-sm font-medium">
                    Phê duyệt phiên bản này
                </button>
            </form>

            <form method="POST" action="{{ route('knowledge.approvals.reject', ['approval' => $record->id]) }}"
                  class="bg-red-50 border border-red-200 rounded-xl p-5">
                @csrf
                @if($version->snapshot_hash)
                    <input type="hidden" name="expected_snapshot_hash" value="{{ $version->snapshot_hash }}">
                @endif
                <h2 class="font-semibold text-red-900">Từ chối &amp; trả lại tác giả</h2>
                <label class="block text-sm text-red-900 mt-3" for="reject_comment">Lý do từ chối (bắt buộc)</label>
                <textarea id="reject_comment" name="comment" rows="3" required minlength="5"
                          class="w-full mt-1 rounded-lg border border-red-300 bg-white p-2.5 text-sm"
                          placeholder="Nêu rõ mục cần bổ sung hoặc chỉnh sửa...">{{ old('comment') }}</textarea>
                <button type="submit" class="mt-3 bg-red-600 hover:bg-red-700 text-white rounded-lg py-2.5 px-5 text-sm font-medium">
                    Từ chối phiên bản
                </button>
            </form>
        </div>
    @endif

    {{-- Khu vực công bố đúng phiên bản đã duyệt --}}
    @if($canPublishNow)
        <form method="POST"
              action="{{ route('knowledge.versions.publish', ['id' => $article->id, 'version' => $version->id]) }}"
              class="mt-6 bg-indigo-50 border border-indigo-200 rounded-xl p-5 flex flex-wrap items-center justify-between gap-4">
            @csrf
            @if($version->snapshot_hash)
                <input type="hidden" name="expected_snapshot_hash" value="{{ $version->snapshot_hash }}">
            @endif
            <div>
                <h2 class="font-semibold text-indigo-900">Sẵn sàng công bố phiên bản v{{ $version->version_number }}</h2>
                <p class="text-sm text-indigo-800 mt-1">
                    Hệ thống sẽ công bố đúng phiên bản đã được phê duyệt này và chuyển bản công bố cũ (nếu có) sang trạng thái đã thay thế.
                </p>
            </div>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2.5 px-5 text-sm font-medium">
                Công bố phiên bản v{{ $version->version_number }}
            </button>
        </form>
    @endif

    {{-- Tác giả hủy yêu cầu đang chờ duyệt --}}
    @if($canCancel)
        <form method="POST" action="{{ route('knowledge.approvals.cancel', ['approval' => $record->id]) }}"
              class="mt-6 bg-slate-50 border border-slate-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-4">
            @csrf
            <label for="cancel_reason">Lý do hủy yêu cầu</label>
            <input class="border rounded-lg p-2 w-full" type="text" id="cancel_reason"
                   name="cancel_reason" required minlength="3" maxlength="500" value="{{ old('cancel_reason') }}">
            <p class="text-sm text-slate-700">Muốn chỉnh sửa thêm nội dung? Bạn có thể hủy yêu cầu đang chờ duyệt này.</p>
            <button type="submit" class="bg-slate-700 hover:bg-slate-800 text-white rounded-lg py-2 px-4 text-sm font-medium">
                Hủy yêu cầu duyệt
            </button>
        </form>
    @endif
</div>
@endsection
