{{-- // Chỉ hiển thị đường dẫn tải nội bộ sau khi lưu thành công. --}}
<section class="mt-6 rounded-xl border bg-white p-5">
    <h2 class="font-semibold text-lg">Nguồn tham khảo và tệp riêng tư</h2>
    @if(!$sources['links'] && !$sources['files'])
        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-amber-900">Cần bổ sung nguồn · Bạn vẫn có thể lưu bản nháp.</p>
    @else
        <ul class="mt-3 space-y-3 text-sm">
            @foreach($sources['links'] as $url)
                <li class="break-all"><a class="text-indigo-700 underline" href="{{ $url }}" target="_blank"
                    rel="noopener noreferrer">{{ $url }} ↗</a></li>
            @endforeach
            @foreach($sources['files'] as $file)
                <li class="break-words">
                    @if(isset($article) && isset($file['id']))
                        <a class="text-indigo-700 underline" href="{{ route('knowledge.drafts.source', ['id' => $article->id, 'source' => $file['id']]) }}">Tải xuống · {{ $file['filename'] }}</a>
                    @else
                        {{ $file['filename'] }}
                    @endif
                    <span class="text-slate-500"> · {{ number_format($file['bytes'] / 1024, 1) }} KiB</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
