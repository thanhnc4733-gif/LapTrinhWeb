
@extends('layout')

@section('title', 'Knowledge - ERP Core')

@section('content')
    <div class="mb-8">
        <h1 class="text-3xl font-bold">
            Quản lý tri thức
        </h1>

        <p class="mt-2 text-slate-500">
            Kho bài tri thức nội bộ doanh nghiệp.
        </p>
    </div>

    <div class="rounded-xl border bg-white p-6">
        <h2 class="text-xl font-semibold mb-4">
            Danh sách bài tri thức
        </h2>

        <table class="w-full text-left">
            <thead class="bg-slate-100">
                <tr>
                    <th class="p-3">ID</th>
                    <th class="p-3">Tiêu đề</th>
                    <th class="p-3">Tác giả</th>
                    <th class="p-3">Trạng thái</th>
                    <th class="p-3">Phiên bản</th>
                </tr>
</thead>
<tbody>
    @forelse ($articles as $article)
        <tr class="border-b hover:bg-slate-50">
            <td class="p-3">
                {{ $article->id }}
            </td>

            <td class="p-3">
    {{ $article->draftVersion?->title ?? 'Chưa có tiêu đề' }}
</td>

            <td class="p-3">
                {{ $article->author?->name ?? 'Không xác định' }}
            </td>

            <td class="p-3">
                <span class="rounded bg-yellow-100
                             px-3 py-1 text-yellow-700">
                    Bản nháp
                </span>
            </td>

            <td class="p-3">
    {{ $article->draftVersion?->version_number ?? '—' }}
</td>
        </tr>
    @empty
        <tr>
            <td colspan="5"
                class="p-8 text-center text-slate-500">
                Chưa có bài tri thức nào.
            </td>
        </tr>
    @endforelse
</tbody>

        </table>

<div class="mt-4">
    {{ $articles->links() }}
</div>

    </div>
@endsection
