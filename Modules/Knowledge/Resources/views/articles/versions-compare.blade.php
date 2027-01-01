@extends('layout')
@section('title', 'Đối chiếu phiên bản | Knowledge')
@section('content')
<div class="max-w-5xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a class="text-sm text-indigo-700" href="{{ route('knowledge.versions.index', ['id' => $article->id]) }}">
                ← Lịch sử phiên bản Bài #{{ $article->id }}
            </a>
            <h1 class="text-2xl font-bold mt-2">Đối chiếu phiên bản</h1>
            <p class="text-sm text-slate-600 mt-1">Chọn 2 phiên bản bất kỳ của Bài #{{ $article->id }} để xem thay đổi tiêu đề, nội dung và nguồn tham chiếu.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('knowledge.versions.compare', ['id' => $article->id]) }}"
          class="mt-6 bg-slate-50 border border-slate-200 rounded-xl p-4 flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-[200px]">
            <label for="from_version" class="block text-sm font-medium text-slate-700">Phiên bản gốc (Cũ)</label>
            <select id="from_version" name="from" class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-sm">
                @foreach($versions as $ver)
                    <option value="{{ $ver->id }}" @selected($fromId === (int) $ver->id)>
                        v{{ $ver->version_number }} ({{ $ver->status }}) — {{ \Illuminate\Support\Str::limit($ver->title, 50) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[200px]">
            <label for="to_version" class="block text-sm font-medium text-slate-700">Phiên bản đích (Mới)</label>
            <select id="to_version" name="to" class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5 text-sm">
                @foreach($versions as $ver)
                    <option value="{{ $ver->id }}" @selected($toId === (int) $ver->id)>
                        v{{ $ver->version_number }} ({{ $ver->status }}) — {{ \Illuminate\Support\Str::limit($ver->title, 50) }}
                    </option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg py-2.5 px-5 text-sm font-medium">
            So sánh
        </button>
    </form>

    @if($comparison)
        @php
            $diff = $comparison['diff'];
            $from = $comparison['from'];
            $to = $comparison['to'];
        @endphp

        <div class="mt-6 flex flex-wrap items-center gap-3 text-sm">
            <span class="font-semibold text-slate-800">v{{ $from->version_number }} → v{{ $to->version_number }}</span>
            <span class="px-2.5 py-1 rounded bg-green-100 text-green-800">+{{ $diff['stats']['added'] }} dòng thêm</span>
            <span class="px-2.5 py-1 rounded bg-red-100 text-red-800">-{{ $diff['stats']['removed'] }} dòng xóa</span>
            <span class="px-2.5 py-1 rounded bg-slate-100 text-slate-700">{{ $diff['stats']['unchanged'] }} dòng giữ nguyên</span>
        </div>

        {{-- Đối chiếu tiêu đề --}}
        <div class="mt-4 bg-white border border-slate-200 rounded-xl p-4 text-sm">
            <h2 class="font-semibold text-slate-700 mb-2">Tiêu đề</h2>
            @if($diff['title_changed'])
                <p class="bg-red-50 text-red-800 px-3 py-1.5 rounded break-words">- {{ $diff['from_title'] }}</p>
                <p class="bg-green-50 text-green-800 px-3 py-1.5 rounded mt-1 break-words">+ {{ $diff['to_title'] }}</p>
            @else
                <p class="text-slate-700 break-words">Không thay đổi: {{ $diff['to_title'] }}</p>
            @endif
        </div>

        {{-- Đối chiếu nội dung từng dòng --}}
        <div class="mt-4 bg-white border border-slate-200 rounded-xl overflow-x-auto">
            <table class="w-full text-xs font-mono border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500">
                        <th class="py-2 px-2 w-12 text-right">v{{ $from->version_number }}</th>
                        <th class="py-2 px-2 w-12 text-right">v{{ $to->version_number }}</th>
                        <th class="py-2 px-2 w-6 text-center">±</th>
                        <th class="py-2 px-3 text-left">Nội dung</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($diff['lines'] as $line)
                        @php
                            $rowClass = match ($line['type']) {
                                'added' => 'bg-green-50 text-green-900',
                                'removed' => 'bg-red-50 text-red-900',
                                default => 'bg-white text-slate-700',
                            };
                            $sign = match ($line['type']) {
                                'added' => '+',
                                'removed' => '-',
                                default => ' ',
                            };
                        @endphp
                        <tr class="border-b border-slate-100 {{ $rowClass }}">
                            <td class="py-1 px-2 text-right text-slate-400 select-none">{{ $line['old_line'] ?? '' }}</td>
                            <td class="py-1 px-2 text-right text-slate-400 select-none">{{ $line['new_line'] ?? '' }}</td>
                            <td class="py-1 px-2 text-center font-bold select-none">{{ $sign }}</td>
                            <td class="py-1 px-3 whitespace-pre-wrap break-words">{{ $line['text'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Đối chiếu nguồn tham chiếu --}}
        <div class="mt-4 bg-white border border-slate-200 rounded-xl p-4 text-sm">
            <h2 class="font-semibold text-slate-700 mb-2">Thay đổi nguồn tham chiếu</h2>
            @php
                $src = $diff['sources'];
                $hasSourceDiff = !empty($src['links']['added']) || !empty($src['links']['removed'])
                    || !empty($src['files']['added']) || !empty($src['files']['removed']);
            @endphp
            @if(!$hasSourceDiff)
                <p class="text-slate-600">Không có thay đổi về liên kết và tệp đính kèm giữa 2 phiên bản.</p>
            @else
                <ul class="space-y-1">
                    @foreach($src['links']['removed'] as $url)
                        <li class="bg-red-50 text-red-800 px-3 py-1 rounded break-all">- Liên kết: {{ $url }}</li>
                    @endforeach
                    @foreach($src['links']['added'] as $url)
                        <li class="bg-green-50 text-green-800 px-3 py-1 rounded break-all">+ Liên kết: {{ $url }}</li>
                    @endforeach
                    @foreach($src['files']['removed'] as $file)
                        <li class="bg-red-50 text-red-800 px-3 py-1 rounded">- Tệp: {{ $file['filename'] }}</li>
                    @endforeach
                    @foreach($src['files']['added'] as $file)
                        <li class="bg-green-50 text-green-800 px-3 py-1 rounded">+ Tệp: {{ $file['filename'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @else
        <p class="mt-6 text-sm text-slate-600">Bài viết cần ít nhất 2 phiên bản hoặc hãy chọn 2 phiên bản để bắt đầu so sánh.</p>
    @endif
</div>
@endsection