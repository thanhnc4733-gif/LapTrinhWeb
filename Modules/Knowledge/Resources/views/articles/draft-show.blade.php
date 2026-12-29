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
