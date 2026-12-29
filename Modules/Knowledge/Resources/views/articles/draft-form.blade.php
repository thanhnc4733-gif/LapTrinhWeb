@extends('layout')
@section('title', 'Soạn bản nháp | Knowledge')
@section('content')
<div class="max-w-4xl mx-auto">
    <a href="{{ route('knowledge.articles.index') }}" class="text-sm text-indigo-700">← Danh sách bài tri thức</a>
    <h1 class="mt-5 text-3xl font-bold">{{ $id ? 'Sửa bản nháp' : 'Tạo bài tri thức' }}</h1>
    <p class="mt-2 text-slate-600">Bản nháp của {{ auth()->user()->name }} · Chưa công bố</p>
    @if($errors->any())
        <ul role="alert" class="mt-4 rounded-lg p-4 bg-red-50 text-red-800">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    <form class="mt-6 p-6 space-y-5 bg-white border rounded-xl" method="post" enctype="multipart/form-data"
          action="{{ $id ? route('knowledge.drafts.update', ['id' => $id]) : route('knowledge.drafts.store') }}">
        @csrf
        @if($id)
            @method('PUT')
            <input type="hidden" name="base_version_id" value="{{ old('base_version_id', $fields['base_version_id']) }}">
        @endif
        <input type="hidden" name="request_key" value="{{ old('request_key', $fields['request_key']) }}">
        <label class="block font-medium">Danh mục
            <select required name="category_id" class="block mt-2 w-full rounded-lg border p-3 font-normal">
                <option value="">Chọn danh mục</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('category_id', $fields['category_id']) == $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </label>
        @if($categories->isEmpty())
            <p class="text-amber-800">Chưa có danh mục đang hoạt động. Hãy tạo một danh mục trước khi lưu.</p>
        @endif
        <label class="block font-medium">Tiêu đề
            <input required name="title" maxlength="255" class="block mt-2 w-full rounded-lg border p-3 font-normal"
                   value="{{ old('title', $fields['title']) }}">
        </label>
        <label class="block font-medium">Nội dung Markdown
            <textarea required name="content" maxlength="50000" rows="10"
                class="block mt-2 w-full rounded-lg border p-3 font-mono font-normal text-sm"
                placeholder="## Mục tiêu&#10;&#10;- Bước đầu tiên&#10;- Bước tiếp theo">{{ old('content', $fields['content']) }}</textarea>
        </label>
        <p class="text-sm text-slate-600">Dùng ## cho đề mục, dấu - cho danh sách và | cho bảng. Trong nội dung, liên kết và ảnh chỉ hiện phần chữ. Hãy thêm URL bên dưới.</p>
        @if($id)
            <label class="block font-medium">Lý do thay đổi
                <input required name="change_reason" maxlength="500" class="block mt-2 w-full rounded-lg border p-3 font-normal"
                       value="{{ old('change_reason', $fields['change_reason']) }}">
            </label>
        @endif
        {{-- // Nguồn luôn gắn với phiên bản. Chỉ đánh dấu gỡ, không xóa tệp của bản cũ. --}}
        <fieldset class="rounded-xl border bg-slate-50 p-4 space-y-3">
            <legend class="font-semibold px-2">Nguồn tham khảo và tệp riêng tư</legend>
            <label class="block text-sm font-medium">Liên kết HTTPS · Mỗi dòng một địa chỉ, tối đa 10
                <textarea class="block w-full mt-2 rounded-lg border p-3 font-mono text-sm" name="source_urls"
                    rows="3" placeholder="https://www.odoo.com/documentation/18.0/applications/productivity/knowledge.html">{{ old('source_urls', implode("\n", $sources['links'])) }}</textarea>
            </label>
            <p class="text-sm text-slate-600">Chỉ kiểm tra định dạng. Không dán liên kết chứa thông tin đăng nhập hoặc mã truy cập.</p>
            @foreach($sources['files'] as $file)
                <label class="block text-sm break-words">
                    <input type="checkbox" name="remove_sources[]" value="{{ $file['id'] }}"
                        @checked(in_array($file['id'], (array) old('remove_sources', [])))>
                    Gỡ khỏi phiên bản mới · {{ $file['filename'] }}
                </label>
            @endforeach
            <label class="block font-medium text-sm">Đính kèm PDF hoặc TXT (UTF-8)
                <input type="file" name="attachments[]" multiple accept=".pdf,.txt" class="mt-2 block w-full text-sm">
            </label>
            <p class="text-sm text-slate-600">Tối đa 3 tệp cho mỗi phiên bản, mỗi tệp tối đa 512 KiB. Nếu có lỗi nhập liệu, hãy chọn lại tệp trước khi lưu.</p>
            @if(!$sources['links'] && !$sources['files'])
                <p class="text-sm text-amber-800">Nếu không có nguồn, bản nháp sẽ được đánh dấu cần bổ sung nguồn.</p>
            @endif
        </fieldset>
        <div class="flex gap-3 flex-wrap">
            <button type="submit" name="action" value="preview" formtarget="_blank" class="border rounded-lg py-3 px-5" @disabled($categories->isEmpty())>Xem trước ↗</button>
            <button type="submit" name="action" value="save" class="rounded-lg bg-indigo-600 text-white font-semibold py-3 px-5 disabled:opacity-40" @disabled($categories->isEmpty())>Lưu bản nháp</button>
        </div>
    </form>
</div>
@endsection
