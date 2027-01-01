<?php

namespace Modules\Knowledge\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Knowledge\Models\Approval;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\ArticleVersion;
use Modules\Knowledge\Services\ApprovalWorkflow;
use Modules\Knowledge\Services\DraftMarkdown;
use Modules\Knowledge\Services\VersionWorkflow;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ApprovalController
{
    public function __construct(
        private ApprovalWorkflow $workflow,
        private DraftMarkdown $markdown
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canReview = ApprovalWorkflow::canApprove($user);
        $canPublish = ApprovalWorkflow::canPublish($user);
        $canWrite = ApprovalWorkflow::canWrite($user);
        abort_unless($canReview || $canPublish || $canWrite, 403);

        $status = (string) $request->query('status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'cancelled', 'all'], true)) {
            $status = 'pending';
        }

        $query = Approval::query()
            ->from('knowledge_approvals as a')
            ->join('knowledge_article_versions as v', function ($join) {
                $join->on('v.id', '=', 'a.version_id')
                    ->on('v.article_id', '=', 'a.article_id');
            })
            ->join('knowledge_articles as art', 'art.id', '=', 'a.article_id')
            ->leftJoin('users as sub', 'sub.id', '=', 'a.submitted_by')
            ->leftJoin('users as rev', 'rev.id', '=', 'a.reviewer_id')
            ->select([
                'a.*',
                'v.version_number',
                'v.title as version_title',
                'v.status as version_status',
                'art.draft_version_id',
                'art.published_version_id',
                'sub.name as submitter_name',
                'rev.name as reviewer_name',
            ])
            ->orderByDesc('a.id');

        if ($status !== 'all') {
            $query->where('a.decision', $status);
        }

        // Tác giả không có quyền duyệt/công bố chỉ xem được yêu cầu do chính mình gửi.
        if (!$canReview && !$canPublish) {
            $query->where('a.submitted_by', $user->getKey());
        }

        $approvals = $query->paginate(15)->withQueryString();

        return response()->view('knowledge::articles.approvals-index', compact(
            'approvals',
            'status',
            'canReview',
            'canPublish',
            'canWrite'
        ))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $approval): Response
    {
        $user = $request->user();
        [$record, $article, $version, $canReview, $canPublish, $isAuthor] = $this->loadAuthorizedApproval($user, $approval);

        $html = $this->markdown->html($version->content);
        $sources = VersionWorkflow::sourcesForVersion($article->id, $version->id);
        $category = $article->category_id
            ? DB::table('knowledge_categories')->where('id', $article->category_id)->value('name')
            : null;

        $userIds = array_values(array_unique(array_filter([
            $article->author_id,
            $record->submitted_by,
            $record->reviewer_id,
        ])));
        $users = DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id');

        $isSelfAuthor = (int) $record->submitted_by === (int) $user->getKey()
            || (int) $article->author_id === (int) $user->getKey();

        $canDecide = $canReview
            && !$isSelfAuthor
            && $record->decision === 'pending'
            && (int) $article->draft_version_id === (int) $version->id
            && $version->status === 'pending_review';

        $canCancel = $isAuthor
            && $record->decision === 'pending'
            && (int) $record->submitted_by === (int) $user->getKey();

        $canPublishNow = $canPublish
            && $record->decision === 'approved'
            && $version->status === 'approved'
            && (int) $article->draft_version_id === (int) $version->id;

        return response()->view('knowledge::articles.approval-show', compact(
            'record',
            'article',
            'version',
            'html',
            'sources',
            'category',
            'users',
            'canDecide',
            'canCancel',
            'canPublishNow',
            'isSelfAuthor',
            'canReview'
        ))->header('Cache-Control', 'private, no-store');
    }

    public function submit(Request $request, int $id): Response
    {
        try {
            [$approval, $repeated] = $this->workflow->submit($request->user(), $id, $request->all());
        } catch (HttpExceptionInterface $error) {
            return $this->handleConflict(
                $request,
                $error,
                route('knowledge.versions.index', ['id' => $id]),
                'Xem lịch sử phiên bản'
            );
        }

        return redirect()->route('knowledge.approvals.show', ['approval' => $approval->id], 303)
            ->with(
                'approval_notice',
                $repeated
                    ? 'Yêu cầu gửi duyệt này đã được ghi nhận trước đó.'
                    : 'Đã gửi phiên bản đi phê duyệt thành công.'
            );
    }

    public function cancel(Request $request, int $approval): Response
    {
        try {
            $record = $this->workflow->cancel($request->user(), $approval, $request->only('cancel_reason'));
        } catch (HttpExceptionInterface $error) {
            return $this->handleConflict(
                $request,
                $error,
                route('knowledge.approvals.show', ['approval' => $approval]),
                'Quay lại yêu cầu phê duyệt'
            );
        }

        $article = Article::query()->whereKey($record->article_id)->first();
        if ($article && $article->published_version_id === null && $article->status === 'draft') {
            return redirect()->route('knowledge.drafts.show', ['id' => $article->id], 303)
                ->with('draft_notice', 'Đã hủy yêu cầu phê duyệt. Bạn có thể tiếp tục chỉnh sửa bản nháp.');
        }

        return redirect()->route('knowledge.versions.index', ['id' => $record->article_id], 303)
            ->with('version_notice', 'Đã hủy yêu cầu phê duyệt.');
    }

    public function approve(Request $request, int $approval): Response
    {
        try {
            $this->workflow->decide($request->user(), $approval, 'approved', $request->all());
        } catch (HttpExceptionInterface $error) {
            return $this->handleConflict(
                $request,
                $error,
                route('knowledge.approvals.show', ['approval' => $approval]),
                'Tải lại trang phê duyệt'
            );
        }

        return redirect()->route('knowledge.approvals.show', ['approval' => $approval], 303)
            ->with('approval_notice', 'Đã phê duyệt phiên bản. Phiên bản sẵn sàng để công bố.');
    }

    public function reject(Request $request, int $approval): Response
    {
        try {
            $this->workflow->decide($request->user(), $approval, 'rejected', $request->all());
        } catch (HttpExceptionInterface $error) {
            return $this->handleConflict(
                $request,
                $error,
                route('knowledge.approvals.show', ['approval' => $approval]),
                'Tải lại trang phê duyệt'
            );
        }

        return redirect()->route('knowledge.approvals.show', ['approval' => $approval], 303)
            ->with('approval_notice', 'Đã từ chối phiên bản và gửi góp ý lại cho tác giả.');
    }

    public function publish(Request $request, int $id, int $version): Response
    {
        try {
            $published = $this->workflow->publish($request->user(), $id, $version, $request->all());
        } catch (HttpExceptionInterface $error) {
            return $this->handleConflict(
                $request,
                $error,
                route('knowledge.versions.index', ['id' => $id]),
                'Quay lại lịch sử phiên bản'
            );
        }

        return redirect()->route('knowledge.versions.index', ['id' => $id], 303)
            ->with('version_notice', 'Đã công bố phiên bản v'.$published->version_number.'.');
    }

    public function downloadSource(Request $request, int $approval, int $source): Response
    {
        [$record, $article, $version] = $this->loadAuthorizedApproval($request->user(), $approval);

        $file = DB::table('knowledge_version_sources as s')
            ->join('knowledge_draft_files as f', 's.file_id', '=', 'f.id')
            ->where('s.id', $source)
            ->where('s.article_id', $article->id)
            ->where('f.article_id', $article->id)
            ->where('s.version_id', $version->id)
            ->first(['f.*']);
        abort_unless($file, 404);

        $bytes = base64_decode($file->body_b64, true);
        abort_unless(is_string($bytes) && hash_equals($file->sha256, hash('sha256', $bytes)), 500);

        $response = response($bytes, 200, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            'attachment',
            $file->filename,
            'knowledge-approval-'.$record->id.'-'.$source.'.'.strtolower(pathinfo($file->filename, PATHINFO_EXTENSION))
        ));

        return $response;
    }

    private function loadAuthorizedApproval($user, int $approvalId): array
    {
        abort_unless($user->can('access Knowledge'), 403);

        $record = Approval::query()->whereKey($approvalId)->firstOrFail();
        $article = Article::query()->whereKey($record->article_id)->firstOrFail();

        $canReview = ApprovalWorkflow::canApprove($user);
        $canPublish = ApprovalWorkflow::canPublish($user);
        $isAuthor = (int) $article->author_id === (int) $user->getKey() && ApprovalWorkflow::canWrite($user);
        abort_unless($canReview || $canPublish || $isAuthor, 403);

        $version = ArticleVersion::query()
            ->where('article_id', $article->id)
            ->whereKey($record->version_id)
            ->firstOrFail();

        return [$record, $article, $version, $canReview, $canPublish, $isAuthor];
    }

    private function handleConflict(
        Request $request,
        HttpExceptionInterface $error,
        string $backUrl,
        string $backLabel
    ): Response {
        if ($error->getStatusCode() !== 409 || $request->expectsJson()) {
            throw $error;
        }

        $message = $error->getMessage() !== ''
            ? $error->getMessage()
            : 'Trạng thái bài viết hoặc phiên bản đã thay đổi. Hãy tải lại trang trước khi thao tác.';

        return response()->view('knowledge::articles.workflow-conflict', compact('message', 'backUrl', 'backLabel'), 409)
            ->header('Cache-Control', 'private, no-store');
    }
}
