@extends('layout')
@section('title', 'Lịch sử phiên bản | Knowledge')
@section('content')
@php
    $statusLabels = [
        'draft' => ['Bản nháp', 'bg-slate-200 text-slate-700'],
        'pending_review' => ['Chờ duyệt', 'bg-amber-100 text-amber-800'],
        'approved' => ['Đã duyệt', 'bg-blue-100 text-blue-800'],
        'rejected' => ['Bị từ chối', 'bg-red-100 text-red-800'],
        'published' => ['Đang công bố', 'bg-green-100 text-green-800'],
        'superseded' => ['Đã thay thế', 'bg-slate-100 text-slate-500'],
    ];
@endphp
<div class="max-w-5xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a class="text-sm text-indigo-700" href="{{ route('knowledge.articles.index') }}">← Danh sách bài tri thức</a>
            <h1 class="text-2xl font-bold mt-2">Lịch sử phiên bản · Bài #{{ $article->id }}</h1>
            <p class="text-sm text-slate-600 mt-1">
                Danh mục: {{ $category ?? 'Chưa phân loại' }} · Trạng thái bài: <strong>{{ $article->status }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($versions->count() >= 2)
                <a class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2.5 px-4 text-sm font-medium"
                   href="{{ route('knowledge.versions.compare', ['id' => $article->id]) }}">
                    Đối chiếu phiên bản
                </a>
            @endif
            <a class="bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg py-2.5 px-4 text-sm font-medium"
               href="{{ route('knowledge.approvals.index') }}">
                Hàng chờ duyệt
            </a>
        </div>
    </div>

    @if(session('version_notice'))
        <p role="status" class="bg-green-50 text-green-800 p-3 rounded-lg my-4">{{ session('version_notice') }}</p>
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

    @if($pendingApproval)
        <div class="mt-4 bg-amber-50 border border-amber-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-amber-900">
                Bài viết đang có yêu cầu phê duyệt <strong>#{{ $pendingApproval->id }}</strong> chờ xử lý. Chỉnh sửa và khôi phục tạm khóa cho đến khi yêu cầu được chốt hoặc hủy.
            </p>
            <a class="text-sm font-medium text-indigo-700 hover:underline"
               href="{{ route('knowledge.approvals.show', ['approval' => $pendingApproval->id]) }}">
                Mở yêu cầu #{{ $pendingApproval->id }} →
            </a>
        </div>
    @endif

    <div class="mt-6 space-y-4">
        @forelse($versions as $ver)
            @php
                [$vLabel, $vClass] = $statusLabels[$ver->status] ?? [$ver->status, 'bg-slate-100 text-slate-700'];
                $verApprovals = $approvalsByVersion->get($ver->id, collect());
                $isCurrentDraft = (int) $article->draft_version_id === (int) $ver->id;
                $isCurrentPublished = (int) $article->published_version_id === (int) $ver->id;
            @endphp
            <div class="bg-white border border-slate-200 rounded-xl p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-lg text-slate-900">v{{ $ver->version_number }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $vClass }}">{{ $vLabel }}</span>
                            @if($isCurrentDraft)
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-xs font-medium">Bản nháp hiện hành</span>
                            @endif
                            @if($isCurrentPublished)
                                <span class="px-2 py-0.5 rounded bg-green-50 text-green-700 text-xs font-medium">Đang công bố</span>
                            @endif
                        </div>
                        <h2 class="font-semibold text-slate-800 mt-2 break-words">{{ $ver->title }}</h2>
                        <p class="text-xs text-slate-500 mt-1">
                            Tạo bởi {{ $users[$ver->created_by] ?? ('User #'.$ver->created_by) }}
                            · {{ $ver->created_at?->format('d/m/Y H:i') }}
                            @if($ver->published_at)
                                · Công bố lúc {{ $ver->published_at->format('d/m/Y H:i') }}
                            @endif
                            @if($ver->restored_from_version_id)
                                · Khôi phục từ bản ID #{{ $ver->restored_from_version_id }}
                            @endif
                        </p>
                        @if($ver->change_reason)
                            <p class="text-sm text-slate-600 mt-2"><strong>Lý do:</strong> {{ $ver->change_reason }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if($article->draft_version_id && (int) $article->draft_version_id !== (int) $ver->id)
                            <a class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg py-2 px-3 font-medium"
                               href="{{ route('knowledge.versions.compare', ['id' => $article->id, 'from' => $ver->id, 'to' => $article->draft_version_id]) }}">
                                So với bản nháp hiện tại
                            </a>
                        @elseif($article->published_version_id && (int) $article->published_version_id !== (int) $ver->id)
                            <a class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg py-2 px-3 font-medium"
                               href="{{ route('knowledge.versions.compare', ['id' => $article->id, 'from' => $article->published_version_id, 'to' => $ver->id]) }}">
                                So với bản đang công bố
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Các lượt phê duyệt gắn với phiên bản này --}}
                @if($verApprovals->isNotEmpty())
                    <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600 space-y-1">
                        @foreach($verApprovals as $app)
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    Lượt duyệt #{{ $app->id }}: <strong>{{ $app->decision }}</strong>
                                    @if($app->reviewer_id)
                                        · Duyệt bởi {{ $users[$app->reviewer_id] ?? ('User #'.$app->reviewer_id) }}
                                    @endif
                                    @if($app->comment)
                                        · "{{ $app->comment }}"
                                    @endif
                                </span>
                                <a class="text-indigo-700 hover:underline"
                                   href="{{ route('knowledge.approvals.show', ['approval' => $app->id]) }}">Chi tiết</a>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Nút gửi duyệt trực tiếp nếu là bản nháp hiện hành của tác giả --}}
                @if($isOwnAuthor && $isCurrentDraft && in_array($ver->status, ['draft', 'rejected'], true) && !$pendingApproval)
                    <a class="underline text-indigo-700" href="{{ route('knowledge.drafts.edit', ['id' => $article->id]) }}">Sửa thành phiên bản mới</a>
                @endif
                @if($isOwnAuthor && $isCurrentDraft && $ver->status === 'draft' && !$pendingApproval)
                    <form method="POST" action="{{ route('knowledge.approvals.submit', ['id' => $article->id]) }}"
                          class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ $submitKey }}">
                        <input type="hidden" name="base_version_id" value="{{ $ver->id }}">
                        <input type="text" name="comment" maxlength="1000"
                               class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-2 text-sm"
                               placeholder="Ghi chú cho người duyệt (không bắt buộc)...">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2 px-4 text-sm font-medium">
                            Gửi duyệt v{{ $ver->version_number }}
                        </button>
                    </form>
                @endif

                {{-- Nút công bố nếu phiên bản đã được duyệt --}}
                @if($canPublish && $isCurrentDraft && $ver->status === 'approved')
                    <form method="POST"
                          action="{{ route('knowledge.versions.publish', ['id' => $article->id, 'version' => $ver->id]) }}"
                          class="mt-4 pt-3 border-t border-slate-100 flex justify-end">
                        @csrf
                        @if($ver->snapshot_hash)
                            <input type="hidden" name="expected_snapshot_hash" value="{{ $ver->snapshot_hash }}">
                        @endif
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white rounded-lg py-2 px-4 text-sm font-medium">
                            Công bố phiên bản v{{ $ver->version_number }}
                        </button>
                    </form>
                @endif

                {{-- Nút khôi phục thành phiên bản nháp mới --}}
                @if($canRestore && !($isCurrentDraft && $ver->status === 'draft'))
                    <form method="POST"
                          action="{{ route('knowledge.versions.restore', ['id' => $article->id, 'version' => $ver->id]) }}"
                          class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="hidden" name="expected_draft_version_id" value="{{ $article->draft_version_id ?? 0 }}">
                        <input type="hidden" name="expected_published_version_id" value="{{ $article->published_version_id ?? 0 }}">
                        <input type="text" name="change_reason" required minlength="3" maxlength="500"
                               class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-2 text-sm"
                               placeholder="Nhập lý do khôi phục phiên bản v{{ $ver->version_number }}...">
                        <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white rounded-lg py-2 px-4 text-sm font-medium">
                            Khôi phục bản v{{ $ver->version_number }} thành nháp mới
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-slate-500">Chưa có phiên bản nào.</p>
        @endforelse
    </div>
</div>
@endsection
