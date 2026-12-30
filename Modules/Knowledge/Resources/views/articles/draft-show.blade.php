@extends('layout')
@section('title', 'Bản nháp | Knowledge')
@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <a class="text-sm text-indigo-700" href="{{ route('knowledge.articles.index') }}">← Danh sách bài tri thức</a>
        <a class="bg-indigo-600 rounded-lg py-3 px-5 text-white" href="{{ route('knowledge.drafts.edit', ['id' => $article->id]) }}">Sửa bản nháp</a>
    </div>
    @if(session('draft_notice'))
        <p role="status" class="bg-green-50 text-green-800 p-3 rounded-lg my-4">{{ session('draft_notice') }}</p>
    @endif
    <p class="mt-8 text-sm text-indigo-800">Bản nháp · Phiên bản {{ $article->draftVersion->version_number }} · {{ $category ?? 'Chưa phân loại' }}</p>
    <h1 class="text-3xl font-bold mt-3 break-words">{{ $article->draftVersion->title }}</h1>
    <p class="text-slate-600 mt-2">{{ auth()->user()->name }} · Bài #{{ $article->id }}</p>
    @include('knowledge::articles.draft-body')
    @include('knowledge::articles.draft-sources')
</div>
@endsection

@extends('layout')
@section('title', 'Bản nháp | Knowledge')
@section('content')
<div class="max-w-4xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <a class="text-sm text-indigo-700" href="{{ route('knowledge.articles.index') }}">← Danh sách bài tri thức</a>
        <div class="flex flex-wrap items-center gap-2">
            <a class="bg-slate-100 hover:bg-slate-200 rounded-lg py-3 px-4 text-slate-800 text-sm font-medium"
               href="{{ route('knowledge.versions.index', ['id' => $article->id]) }}">Lịch sử phiên bản</a>
            <a class="bg-indigo-600 rounded-lg py-3 px-5 text-white" href="{{ route('knowledge.drafts.edit', ['id' => $article->id]) }}">Sửa bản nháp</a>
        </div>
    </div>
    @if(session('draft_notice'))
        <p role="status" class="bg-green-50 text-green-800 p-3 rounded-lg my-4">{{ session('draft_notice') }}</p>
    @endif
    <p class="mt-8 text-sm text-indigo-800">Bản nháp · Phiên bản {{ $article->draftVersion->version_number }} · {{ $category ?? 'Chưa phân loại' }}</p>
    <h1 class="text-3xl font-bold mt-3 break-words">{{ $article->draftVersion->title }}</h1>
    <p class="text-slate-600 mt-2">{{ auth()->user()->name }} · Bài #{{ $article->id }}</p>
    @include('knowledge::articles.draft-body')
    @include('knowledge::articles.draft-sources')

    <form method="POST" action="{{ route('knowledge.approvals.submit', ['id' => $article->id]) }}"
          class="mt-8 bg-slate-50 border border-slate-200 rounded-xl p-5">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="base_version_id" value="{{ $article->draft_version_id }}">
        <h2 class="font-semibold text-slate-900">Trình duyệt phiên bản v{{ $article->draftVersion->version_number }}</h2>
        <p class="text-sm text-slate-600 mt-1">Hệ thống sẽ khóa đúng phiên bản hiện tại để người duyệt rà soát nội dung và nguồn tham chiếu.</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <input type="text" name="comment" maxlength="1000"
                   class="flex-1 min-w-[220px] rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"
                   placeholder="Ghi chú gửi người duyệt (không bắt buộc)...">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2.5 px-5 text-sm font-medium">
                Gửi phê duyệt
            </button>
        </div>
    </form>
</div>
@endsection