@extends('layout')
@section('title', 'Xung đột trạng thái | Knowledge')
@section('content')
<div class="max-w-2xl mx-auto mt-8 bg-amber-50 border border-amber-200 rounded-xl p-6">
    <p class="text-xs font-semibold uppercase tracking-wide text-amber-800">HTTP 409 · Xung đột phiên bản / trạng thái</p>
    <h1 class="text-xl font-bold text-amber-950 mt-2">Không thể hoàn tất thao tác</h1>
    <p class="text-sm text-amber-900 mt-3">{{ $message }}</p>
    <div class="mt-5">
        <a href="{{ $backUrl }}" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2.5 px-5 text-sm font-medium">
            {{ $backLabel }}
        </a>
    </div>
</div>
@endsection