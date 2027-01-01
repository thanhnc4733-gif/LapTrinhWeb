<?php

use Modules\Knowledge\Http\Controllers\ApprovalController;
use Modules\Knowledge\Http\Controllers\ArticleController;
use Modules\Knowledge\Http\Controllers\VersionController;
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

// Knowledge week 2 | approval, publish, version history, diff and restore (KNW-MF-02 / KNW-MF-04)
Route::middleware(['auth', 'can:access Knowledge'])
    ->prefix('modules/knowledge')
    ->group(function () {
        // Hàng chờ và chi tiết yêu cầu phê duyệt (kiểm tra quyền chi tiết theo vai trò tại controller)
        Route::get('/approvals', [ApprovalController::class, 'index'])
            ->name('knowledge.approvals.index');
        Route::get('/approvals/{approval}', [ApprovalController::class, 'show'])
            ->whereNumber('approval')->name('knowledge.approvals.show');
        Route::get('/approvals/{approval}/sources/{source}', [ApprovalController::class, 'downloadSource'])
            ->whereNumber('approval')->whereNumber('source')->name('knowledge.approvals.source');

        // Tác giả gửi duyệt và hủy yêu cầu đang chờ
        Route::post('/articles/{id}/approvals', [ApprovalController::class, 'submit'])
            ->whereNumber('id')
            ->middleware('can:knowledge.articles.write')
            ->name('knowledge.approvals.submit');
        Route::post('/approvals/{approval}/cancel', [ApprovalController::class, 'cancel'])
            ->whereNumber('approval')
            ->middleware('can:knowledge.articles.write')
            ->name('knowledge.approvals.cancel');

        // Người duyệt chấp thuận hoặc từ chối
        Route::post('/approvals/{approval}/approve', [ApprovalController::class, 'approve'])
            ->whereNumber('approval')
            ->middleware('can:knowledge.articles.approve')
            ->name('knowledge.approvals.approve');
        Route::post('/approvals/{approval}/reject', [ApprovalController::class, 'reject'])
            ->whereNumber('approval')
            ->middleware('can:knowledge.articles.approve')
            ->name('knowledge.approvals.reject');

        // Công bố đúng phiên bản đã được phê duyệt
        Route::post('/articles/{id}/versions/{version}/publish', [ApprovalController::class, 'publish'])
            ->whereNumber('id')->whereNumber('version')
            ->middleware('can:knowledge.articles.publish')
            ->name('knowledge.versions.publish');

        // Lịch sử phiên bản, đối chiếu và khôi phục
        Route::get('/articles/{id}/versions', [VersionController::class, 'index'])
            ->whereNumber('id')->name('knowledge.versions.index');
        Route::get('/articles/{id}/versions/compare', [VersionController::class, 'compare'])
            ->whereNumber('id')->name('knowledge.versions.compare');
        Route::post('/articles/{id}/versions/{version}/restore', [VersionController::class, 'restore'])
            ->whereNumber('id')->whereNumber('version')
            ->middleware('can:knowledge.articles.write')
            ->name('knowledge.versions.restore');
    });
