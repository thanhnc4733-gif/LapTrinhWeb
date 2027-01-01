@extends('layout')
@section('title', 'Thay đổi chưa được lưu | Knowledge')
@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6" role="alert">
        <p class="text-sm font-semibold text-amber-800">Knowledge · Thay đổi chưa được lưu</p>
        @if($reason === 'stale')
            <h1 class="mt-2 text-2xl font-bold">Bài viết đã có phiên bản mới</h1>
            <p class="mt-3">Mở bản mới nhất ở tab khác, đối chiếu và chép phần cần giữ vào bản mới.</p>
        @elseif($reason === 'pending')
            <h1 class="mt-2 text-2xl font-bold">Bài viết đang chờ duyệt</h1>
            <p class="mt-3">Bạn có thể sao chép phần vừa soạn để sử dụng sau khi có kết quả duyệt.</p>
        @else
            <h1 class="mt-2 text-2xl font-bold">Biểu mẫu này đã được dùng để lưu nội dung khác</h1>
            <p class="mt-3">Kiểm tra bài đã lưu trước khi mở biểu mẫu mới để tránh tạo trùng.</p>
        @endif
        @if($latest !== null)
            <dl class="mt-5 grid grid-cols-2 gap-3 text-sm">
                <div class="rounded-lg bg-white p-3">
                    <dt>Bản bạn đang sửa</dt>
                    <dd class="mt-1 font-bold">{{ $base === null ? 'Không xác định' : 'Phiên bản '.$base }}</dd>
                </div>
                <div class="rounded-lg bg-white p-3">
                    <dt>Bản đã lưu gần nhất</dt>
                    <dd class="mt-1 font-bold text-emerald-800">Phiên bản {{ $latest }}</dd>
                </div>
            </dl>
        @endif
    </section>
    <section class="space-y-4 rounded-2xl border bg-white p-6">
        <h2 class="text-lg font-semibold">Nội dung chưa lưu</h2>
        <p class="text-sm text-slate-600">Giữ tab này mở cho đến khi bạn sao chép xong. Đóng hoặc tải lại trang có thể làm mất phần vừa soạn.</p>
        <label class="block text-sm font-medium">Tiêu đề
            <input readonly class="mt-1 block w-full rounded-lg border bg-slate-50 p-3" value="{{ $fields['title'] }}">
        </label>
        <label class="block text-sm font-medium" for="knw-unsaved">Nội dung Markdown</label>
        <textarea id="knw-unsaved" readonly rows="9" class="block w-full rounded-lg border bg-slate-50 p-3 font-mono text-sm">{{ $fields['content'] }}</textarea>
        @if($fields['change_reason'] !== null)
            <p class="whitespace-pre-wrap break-words text-sm"><strong>Lý do thay đổi</strong> · {{ $fields['change_reason'] }}</p>
        @endif
        <p class="text-sm text-slate-600">Mã danh mục đã chọn · {{ $fields['category_id'] }}</p>
        {{-- // Giữ liên kết dưới dạng chữ để sao chép, không tự gửi lại tệp. --}}
        @if($fields['sources']['links'])
            <label class="block text-sm font-medium">Liên kết chưa lưu
                <textarea readonly rows="3" class="mt-2 w-full rounded-lg border p-3">{{ implode("\n", $fields['sources']['links']) }}</textarea>
            </label>
        @endif
        @if($fields['sources']['files'] || $fields['sources']['remove'])
            <p class="text-sm text-amber-800">Các thao tác thêm hoặc gỡ tệp chưa được lưu. Hãy kiểm tra lại trên phiên bản mới.</p>
            @foreach($fields['sources']['files'] as $file)
                <p class="text-sm">Cần chọn lại · {{ $file['filename'] }}</p>
            @endforeach
        @endif
        <div class="flex flex-wrap gap-3">
            <button hidden type="button" id="knw-copy" class="rounded-lg border px-4 py-3 text-sm font-semibold">Sao chép nội dung</button>
            <a class="rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white" target="_blank" rel="noopener noreferrer"
               href="{{ $id === null ? route('knowledge.articles.index') : route('knowledge.drafts.show', ['id' => $id]) }}">
                {{ $id === null ? 'Mở danh sách bài viết' : 'Mở bản mới nhất' }} ↗
            </a>
        </div>
        <p id="knw-copy-result" role="status" class="text-sm text-slate-600">Bạn cũng có thể chọn ô nội dung rồi nhấn Ctrl+A và Ctrl+C.</p>
    </section>
</div>
<script>
(() => {
    const button = document.getElementById('knw-copy');
    const field = document.getElementById('knw-unsaved');
    const result = document.getElementById('knw-copy-result');
    button.hidden = false;
    button.addEventListener('click', async () => {
        field.focus();
        field.select();
        try {
            await navigator.clipboard.writeText(field.value);
            result.textContent = 'Đã sao chép nội dung Markdown. Tiêu đề và lý do cần sao chép riêng.';
        } catch {
            result.textContent = 'Đã chọn nội dung. Nhấn Ctrl+C để sao chép.';
        }
    });
})();
</script>
@endsection
