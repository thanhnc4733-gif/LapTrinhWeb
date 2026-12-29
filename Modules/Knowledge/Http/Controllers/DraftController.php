<?php

namespace Modules\Knowledge\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Knowledge\Services\DraftMarkdown;
use Modules\Knowledge\Services\DraftSources;
use Modules\Knowledge\Services\DraftWorkflow;
use Symfony\Component\HttpFoundation\Response;

final class DraftController
{
    public function __construct(private DraftWorkflow $workflow, private DraftMarkdown $markdown) {}

    public function form(Request $request, ?int $id = null): Response
    {
        abort_unless(DraftWorkflow::allowed($request->user()), 403);
        $article = $id === null ? null : $this->workflow->own($request->user(), $id);
        // Chỉ nạp thông tin nguồn sau khi kiểm tra quyền của người soạn.
        $sources = DraftSources::current($article);
        return $this->editor($id, [
            'title' => $article?->draftVersion?->title ?? '',
            'content' => $article?->draftVersion?->content ?? '',
            'category_id' => $article?->category_id,
            'request_key' => (string) Str::uuid(),
            'base_version_id' => $article?->draft_version_id,
            'change_reason' => '',
        ], $sources);
    }

    private function editor(?int $id, array $fields, array $sources): Response
    {
        $categories = DB::table('knowledge_categories')->where('is_active', true)
            ->orderBy('name')->get(['id', 'name']);
        return response()->view('knowledge::articles.draft-form', compact('id', 'fields', 'categories', 'sources'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function submit(Request $request, ?int $id = null): Response
    {
        $action = $request->input('action');
        abort_unless(in_array($action, ['preview', 'save'], true), 422);
        if ($action === 'preview') {
            $data = $this->workflow->validateForm($request->user(), $id, $request->all());
            $this->workflow->checkCategory($data['category_id']);
            // Chỉ dựng bản xem trước. Không lưu tệp tạm vào cơ sở dữ liệu.
            $current = $id === null ? null : $this->workflow->own($request->user(), $id);
            if ($current && (int) $current->draft_version_id !== $data['base_version_id']) {
                return $this->conflict($request, $id);
            }
            $sources = DraftSources::merge(DraftSources::current($current), $data['sources']);
            $html = $this->markdown->html($data['content']);
            return response()->view('knowledge::articles.draft-preview', compact('data', 'sources', 'html'))
                ->header('Cache-Control', 'private, no-store');
        }
        try {
            [$savedId, $repeated] = $this->workflow->save($request->user(), $id, $request->all());
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
            if ($error->getStatusCode() !== 409 || $request->expectsJson()) {
                throw $error;
            }

            return $this->conflict($request, $id);
        }
        return redirect()->route('knowledge.drafts.show', ['id' => $savedId], 303)
            ->with('draft_notice', $repeated ? 'Yêu cầu đã được xử lý. Không tạo thêm phiên bản.' : 'Đã lưu bản nháp.');
    }

    private function conflict(Request $request, ?int $id): Response
    {
        // Xác thực lại quyền sau khi hoàn tác. Không tự gửi lại nội dung chưa lưu.
        $fields = $this->workflow->validateForm($request->user(), $id, $request->all());
        $base = $latest = null;
        $reason = 'key';
        if ($id !== null) {
            $article = $this->workflow->own($request->user(), $id);
            $latest = (int) $article->draftVersion->version_number;
            $base = DB::table('knowledge_article_versions')
                ->where('article_id', $id)->where('id', $fields['base_version_id'])
                ->value('version_number');
            if ((int) $article->draft_version_id !== $fields['base_version_id']) {
                $reason = 'stale';
            } elseif (DB::table('knowledge_approvals')->where('article_id', $id)
                ->where('decision', 'pending')->exists()) {
                $reason = 'pending';
            }
        }

        return response()->view('knowledge::articles.draft-conflict',
            compact('fields', 'id', 'base', 'latest', 'reason'), 409)
            ->header('Cache-Control', 'private, no-store');
    }

    // Kiểm tra quyền lại khi mở URL trực tiếp, kể cả khi người dùng biết mã tệp.
    public function download(Request $request, int $id, int $source): Response
    {
        $article = $this->workflow->own($request->user(), $id);
        $file = DB::table('knowledge_version_sources as s')
            ->join('knowledge_draft_files as f', 's.file_id', '=', 'f.id')
            ->where('s.id', $source)->where('s.article_id', $id)->where('f.article_id', $id)
            ->where('s.version_id', $article->draft_version_id)->first(['f.*']);
        abort_unless($file, 404);
        $bytes = base64_decode($file->body_b64, true);
        abort_unless(is_string($bytes) && hash_equals($file->sha256, hash('sha256', $bytes)), 500);
        $response = response($bytes, 200, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            'attachment', $file->filename, 'knowledge-'.$source.'.'.strtolower(pathinfo($file->filename, PATHINFO_EXTENSION))
        ));
        return $response;
    }

    public function show(Request $request, int $id): Response
    {
        $article = $this->workflow->own($request->user(), $id);
        $html = $this->markdown->html($article->draftVersion->content);
        $sources = DraftSources::current($article);
        $category = DB::table('knowledge_categories')->where('id', $article->category_id)->value('name');
        return response()->view('knowledge::articles.draft-show', compact('article', 'html', 'category', 'sources'))
            ->header('Cache-Control', 'private, no-store');
    }
}
