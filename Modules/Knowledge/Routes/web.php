<?php

use Modules\Knowledge\Http\Controllers\ArticleController;
use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Knowledge; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/knowledge', '/modules/knowledge/examples')
    ->middleware(['auth', 'can:access Knowledge'])->name('modules.knowledge.index');
ExampleRoutes::register('Knowledge', 'knowledge');
Route::get(
    '/modules/knowledge/articles',
    [ArticleController::class, 'index']
)->middleware(['auth', 'can:access Knowledge'])
 ->name('knowledge.articles.index');

// Knowledge week 2 | personal drafts
Route::middleware(['auth', 'can:access Knowledge', 'can:knowledge.articles.write'])
    ->prefix('modules/knowledge/articles')->name('knowledge.drafts.')
    ->controller(\Modules\Knowledge\Http\Controllers\DraftController::class)
    ->group(function () {
        Route::get('/create', 'form')->name('create');
        Route::post('/', 'submit')->name('store');
        Route::get('/{id}/draft', 'show')->whereNumber('id')->name('show');
        Route::get('/{id}/edit', 'form')->whereNumber('id')->name('edit');
        Route::put('/{id}/draft', 'submit')->whereNumber('id')->name('update');
    });

// KNW-MF-01. Kiểm tra quyền tại route và đối chiếu chủ bài trong controller mỗi lần tải.
Route::get('/modules/knowledge/articles/{id}/draft/sources/{source}',
    [\Modules\Knowledge\Http\Controllers\DraftController::class, 'download'])
    ->whereNumber('id')->whereNumber('source')
    ->middleware(['auth', 'can:access Knowledge', 'can:knowledge.articles.write'])
    ->name('knowledge.drafts.source');
