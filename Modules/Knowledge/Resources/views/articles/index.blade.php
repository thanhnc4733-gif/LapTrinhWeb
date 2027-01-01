@extends('layout')
@section('title', 'Knowledge - ERP Core')
@section('content')
@php
    $actor = auth()->user();
    $write = \Modules\Knowledge\Services\DraftWorkflow::allowed($actor);
    $queue = $write || \Modules\Knowledge\Services\ApprovalWorkflow::canApprove($actor)
        || \Modules\Knowledge\Services\ApprovalWorkflow::canPublish($actor);
    $labels = ['draft' => 'Bản nháp', 'pending_review' => 'Chờ duyệt', 'approved' => 'Đã duyệt',
        'rejected' => 'Cần chỉnh sửa', 'published' => 'Đã công bố'];
@endphp
<div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold">Quản lý tri thức</h1>
        <p class="mt-2 text-slate-500">Kho bài tri thức nội bộ doanh nghiệp.</p>
    </div>
    <div class="flex flex-wrap gap-3">
        @if($queue)
            <a class="rounded-lg border bg-white px-5 py-3 text-indigo-700" href="{{ route('knowledge.approvals.index') }}">Hàng chờ duyệt</a>
        @endif
        @if($write)
            <a class="rounded-lg bg-indigo-600 px-5 py-3 font-semibold text-white" href="{{ route('knowledge.drafts.create') }}">+ Tạo bài tri thức</a>
        @endif
    </div>
</div>
@if($write)
<div class="rounded-xl border bg-white p-6 overflow-x-auto">
    <h2 class="text-xl font-semibold mb-4">Bài tri thức của tôi</h2>
    <table class="w-full text-left">
        <thead class="bg-slate-100">
            <tr>
                @foreach(['ID', 'Tiêu đề', 'Tác giả', 'Trạng thái', 'Phiên bản', 'Thao tác'] as $label)
                    <th scope="col" class="p-3">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($articles as $article)
                @php
                    $version = $article->draftVersion ?? $article->publishedVersion;
                    $editable = in_array($article->draftVersion?->status, ['draft', 'rejected'], true);
                    $history = route('knowledge.versions.index', ['id' => $article->id]);
                    $target = $editable ? route('knowledge.drafts.show', ['id' => $article->id]) : $history;
                @endphp
                <tr class="border-b hover:bg-slate-50">
                    <td class="p-3">{{ $article->id }}</td>
                    <td class="p-3"><a class="text-indigo-700 underline" href="{{ $target }}">{{ $version?->title ?? 'Chưa có tiêu đề' }}</a></td>
                    <td class="p-3">{{ $article->author?->name ?? 'Không xác định' }}</td>
                    <td class="p-3">
                        {{ $labels[$version?->status] ?? 'Chưa có phiên bản' }}
                        @if($article->draftVersion && $article->publishedVersion)
                            <p class="text-sm text-green-700">Đang công bố v{{ $article->publishedVersion->version_number }}</p>
                        @endif
                    </td>
                    <td class="p-3">{{ $version?->version_number ?? '—' }}</td>
                    <td class="p-3"><a class="underline text-indigo-700" href="{{ $history }}">Lịch sử</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="p-8 text-center text-slate-500">Chưa có bài tri thức nào.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-4">{{ $articles->links() }}</div>
</div>
@elseif(!$queue)
    <p>Bạn chưa có quyền soạn bản nháp.</p>
@endif
@endsection
