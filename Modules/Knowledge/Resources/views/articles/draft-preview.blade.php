@extends('layout')
@section('title', 'Xem trước bản nháp | Knowledge')
@section('content')
{{-- // Xem trước ở tab khác để trình duyệt giữ nguyên tệp đã chọn trên biểu mẫu. --}}
<div class="mx-auto max-w-4xl">
    <p class="rounded-lg border bg-indigo-50 p-4 text-indigo-900">Đang xem trước · Chưa lưu. Hãy trở lại tab soạn bài để tiếp tục.</p>
    <h1 class="mt-5 text-3xl font-bold break-words">{{ $data['title'] }}</h1>
    @include('knowledge::articles.draft-body')
    @include('knowledge::articles.draft-sources')
</div>
@endsection
