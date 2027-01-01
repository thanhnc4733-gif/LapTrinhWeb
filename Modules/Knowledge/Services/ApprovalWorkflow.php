<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Models\Approval;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\ArticleVersion;

final class ApprovalWorkflow
{
    public static function canWrite(User $user): bool
    {
        return DraftWorkflow::allowed($user);
    }

    public static function canApprove(User $user): bool
    {
        return $user->can('access Knowledge') && $user->can('knowledge.articles.approve');
    }

    public static function canPublish(User $user): bool
    {
        return $user->can('access Knowledge') && $user->can('knowledge.articles.publish');
    }

    private function checkActiveCategory(?int $categoryId): void
    {
        if ($categoryId === null) {
            throw ValidationException::withMessages(['category_id' => 'Bài viết chưa chọn danh mục hợp lệ.']);
        }
        $active = DB::table('knowledge_categories')
            ->where('id', $categoryId)
            ->where('is_active', true)
            ->sharedLock()
            ->exists();
        if (!$active) {
            throw ValidationException::withMessages(['category_id' => 'Danh mục không còn hoạt động.']);
        }
    }

    /**
     * Tác giả gửi phiên bản nháp hiện tại để phê duyệt (KNW-MF-02).
     *
     * @return array{0: Approval, 1: bool} [approval, isReplay]
     */
    public function submit(User $author, int $articleId, array $input): array
    {
        abort_unless(self::canWrite($author), 403);

        $data = Validator::make($input, [
            'idempotency_key' => ['required', 'uuid', 'max:100'],
            'base_version_id' => ['required', 'integer', 'min:1'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'idempotency_key.required' => 'Thiếu mã chống gửi trùng yêu cầu.',
            'idempotency_key.uuid' => 'Mã yêu cầu phê duyệt không hợp lệ.',
            'base_version_id.required' => 'Thiếu thông tin phiên bản gửi duyệt.',
        ])->validate();

        $actorId = (int) $author->getKey();
        $key = strtolower(trim($data['idempotency_key']));
        $baseVersionId = (int) $data['base_version_id'];
        $note = isset($data['comment']) ? trim(str_replace(["\r\n", "\r"], "\n", (string) $data['comment'])) : null;
        $note = $note === '' ? null : $note;

        $replay = function () use ($actorId, $key, $articleId, $baseVersionId): ?array {
            $existing = Approval::query()
                ->where('submitted_by', $actorId)
                ->where('idempotency_key', $key)
                ->first();
            if (!$existing) {
                return null;
            }
            abort_unless(
                (int) $existing->article_id === $articleId && (int) $existing->version_id === $baseVersionId,
                409,
                'Mã yêu cầu gửi duyệt đã được dùng cho phiên bản khác.'
            );
            return [$existing, true];
        };

        try {
            return DB::transaction(function () use ($actorId, $articleId, $key, $baseVersionId, $note, $replay) {
                // Khóa cùng dòng bài viết để tránh xung đột với luồng lưu nháp của DraftWorkflow.
                $article = Article::query()
                    ->whereKey($articleId)
                    ->where('author_id', $actorId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($prior = $replay()) {
                    return $prior;
                }

                abort_if(
                    $article->draft_version_id === null || (int) $article->draft_version_id !== $baseVersionId,
                    409,
                    'Phiên bản nháp đã thay đổi. Hãy tải lại bài viết trước khi gửi duyệt.'
                );

                abort_if(
                    Approval::query()->where('article_id', $article->id)->where('decision', 'pending')->exists(),
                    409,
                    'Bài viết đang có một yêu cầu phê duyệt chờ xử lý.'
                );

                $version = ArticleVersion::query()
                    ->where('article_id', $article->id)
                    ->whereKey($baseVersionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $version->status === 'draft',
                    409,
                    'Chỉ có thể gửi duyệt phiên bản đang ở trạng thái bản nháp.'
                );

                $this->checkActiveCategory($article->category_id);

                $approval = new Approval();
                $approval->article_id = $article->id;
                $approval->version_id = $version->id;
                $approval->submitted_by = $actorId;
                $approval->decision = 'pending';
                $approval->comment = $note;
                $approval->idempotency_key = $key;
                $approval->saveOrFail();

                $version->status = 'pending_review';
                $version->saveOrFail();

                if ($article->published_version_id === null) {
                    $article->status = 'pending_review';
                    $article->saveOrFail();
                }

                return [$approval, false];
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            return $replay() ?? throw $e;
        }
    }

    /**
     * Tác giả hủy yêu cầu đang chờ duyệt để quay lại chỉnh sửa bản nháp.
     */
    public function cancel(User $author, int $approvalId, array $input = []): Approval
    {
        abort_unless(self::canWrite($author), 403);
        $actorId = (int) $author->getKey();

        return DB::transaction(function () use ($actorId, $approvalId, $input) {
            $approval = Approval::query()->whereKey($approvalId)->lockForUpdate()->firstOrFail();
            $article = Article::query()->whereKey($approval->article_id)->lockForUpdate()->firstOrFail();

            abort_unless(
                (int) $approval->submitted_by === $actorId && (int) $article->author_id === $actorId,
                403,
                'Chỉ tác giả gửi duyệt mới được hủy yêu cầu này.'
            );

            abort_unless($approval->decision === 'pending', 409, 'Yêu cầu phê duyệt đã được xử lý, không thể hủy.');

            $version = ArticleVersion::query()
                ->where('article_id', $article->id)
                ->whereKey($approval->version_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $article->draft_version_id === (int) $version->id
                && $version->status === 'pending_review', 409, 'Phiên bản chờ duyệt đã thay đổi.');
            $reason = $input['cancel_reason'] ?? null;
            $validated = Validator::make(['cancel_reason' => is_string($reason) ? trim($reason) : null],
                ['cancel_reason' => ['required', 'string', 'min:3', 'max:500']],
                ['cancel_reason.required' => 'Hãy ghi lý do hủy yêu cầu.'])->validate();
            $approval->comment = trim(($approval->comment ?? '')."\nLý do hủy: ".$validated['cancel_reason']);
            $approval->decision = 'cancelled';
            $approval->decided_at = now();
            $approval->saveOrFail();

            if ($version->status === 'pending_review') {
                $version->status = 'draft';
                $version->saveOrFail();
            }

            if ($article->published_version_id === null && (int) $article->draft_version_id === (int) $version->id) {
                $article->status = 'draft';
                $article->saveOrFail();
            }

            return $approval;
        }, 3);
    }

    /**
     * Người duyệt chấp thuận hoặc từ chối yêu cầu (KNW-MF-02 / KNW-AC-02).
     */
    public function decide(User $reviewer, int $approvalId, string $decision, array $input): Approval
    {
        abort_unless(self::canApprove($reviewer), 403);
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);

        $commentRules = $decision === 'rejected'
            ? ['required', 'string', 'min:5', 'max:1000']
            : ['nullable', 'string', 'max:1000'];

        $data = Validator::make($input, [
            'comment' => $commentRules,
            'expected_snapshot_hash' => ['nullable', 'string', 'size:64'],
        ], [
            'comment.required' => 'Hãy nhập lý do từ chối để tác giả chỉnh sửa.',
            'comment.min' => 'Lý do từ chối cần tối thiểu :min ký tự.',
        ])->validate();

        $reviewerId = (int) $reviewer->getKey();
        $comment = isset($data['comment']) ? trim(str_replace(["\r\n", "\r"], "\n", (string) $data['comment'])) : null;
        $comment = $comment === '' ? null : $comment;
        $expectedHash = $data['expected_snapshot_hash'] ?? null;

        return DB::transaction(function () use ($reviewerId, $approvalId, $decision, $comment, $expectedHash) {
            $approval = Approval::query()->whereKey($approvalId)->lockForUpdate()->firstOrFail();
            $article = Article::query()->whereKey($approval->article_id)->lockForUpdate()->firstOrFail();

            abort_if(
                (int) $approval->submitted_by === $reviewerId || (int) $article->author_id === $reviewerId,
                403,
                'Tác giả không được tự phê duyệt bài viết của chính mình.'
            );

            abort_unless($approval->decision === 'pending', 409, 'Yêu cầu phê duyệt này đã được chốt trước đó.');

            $version = ArticleVersion::query()
                ->where('article_id', $article->id)
                ->whereKey($approval->version_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                (int) $article->draft_version_id !== (int) $version->id || $version->status !== 'pending_review',
                409,
                'Phiên bản gửi duyệt không còn khớp trạng thái chờ duyệt.'
            );

            $this->checkSnapshot($article, $version, $expectedHash);

            if ($decision === 'approved') {
                $this->checkActiveCategory($article->category_id);
            }

            $approval->reviewer_id = $reviewerId;
            $approval->decision = $decision;
            $approval->comment = $approval->comment === null ? $comment
                : trim('Ghi chú gửi duyệt: '.$approval->comment."\nPhản hồi: ".($comment ?? 'Đã duyệt'));
            $approval->decided_at = now();
            $approval->saveOrFail();

            $version->status = $decision === 'approved' ? 'approved' : 'rejected';
            $version->saveOrFail();

            if ($article->published_version_id === null) {
                $article->status = $decision === 'approved' ? 'approved' : 'rejected';
                $article->saveOrFail();
            }

            return $approval;
        }, 3);
    }

    /**
     * Công bố đúng phiên bản đã được phê duyệt hợp lệ (KNW-AC-02).
     */
    public function publish(User $publisher, int $articleId, int $versionId, array $input = []): ArticleVersion
    {
        abort_unless(self::canPublish($publisher), 403);

        $data = Validator::make($input, [
            'expected_snapshot_hash' => ['nullable', 'string', 'size:64'],
        ])->validate();
        $expectedHash = $data['expected_snapshot_hash'] ?? null;

        return DB::transaction(function () use ($articleId, $versionId, $expectedHash) {
            $article = Article::query()->whereKey($articleId)->lockForUpdate()->firstOrFail();

            $version = ArticleVersion::query()
                ->where('article_id', $article->id)
                ->whereKey($versionId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(
                (int) $article->published_version_id === (int) $version->id && $version->status === 'published',
                409,
                'Phiên bản này đã được công bố.'
            );

            abort_unless(
                $version->status === 'approved' && (int) $article->draft_version_id === (int) $version->id,
                409,
                'Chỉ được công bố đúng phiên bản hiện hành đã được phê duyệt.'
            );

            $this->checkSnapshot($article, $version, $expectedHash);

            $validApproval = Approval::query()
                ->where('article_id', $article->id)
                ->where('version_id', $version->id)
                ->where('decision', 'approved')
                ->whereNotNull('reviewer_id')
                ->whereColumn('reviewer_id', '!=', 'submitted_by')
                ->exists();

            abort_unless($validApproval, 409, 'Không tìm thấy bản ghi phê duyệt hợp lệ cho phiên bản này.');

            $this->checkActiveCategory($article->category_id);

            // Đánh dấu phiên bản công bố cũ (nếu có) là đã được thay thế, không xóa lịch sử.
            if ($article->published_version_id !== null && (int) $article->published_version_id !== (int) $version->id) {
                ArticleVersion::query()
                    ->where('article_id', $article->id)
                    ->whereKey($article->published_version_id)
                    ->where('status', 'published')
                    ->update(['status' => 'superseded', 'updated_at' => now()]);
            }

            $version->status = 'published';
            $version->published_at = now();
            $version->saveOrFail();

            $article->published_version_id = $version->id;
            $article->draft_version_id = null;
            $article->status = 'published';
            $article->saveOrFail();

            return $version;
        }, 3);
    }

    // So khớp với dữ liệu thật trong giao dịch, kể cả liên kết và mô tả tệp.
    private function checkSnapshot(Article $article, ArticleVersion $version, ?string $expected): void
    {
        $actual = DraftSources::snapshot([
            'category_id' => (int) $article->category_id,
            'title' => $version->title,
            'content' => $version->content,
        ], DraftSources::current($article));
        abort_unless(is_string($expected) && is_string($version->snapshot_hash)
            && hash_equals($version->snapshot_hash, $expected) && hash_equals($actual, $expected),
            409, 'Thiếu mã phiên bản hoặc nội dung đã đổi. Hãy mở lại yêu cầu duyệt.');
    }
}
