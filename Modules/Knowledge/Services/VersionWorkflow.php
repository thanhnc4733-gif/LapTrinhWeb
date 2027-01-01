<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Models\Approval;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\ArticleVersion;

final class VersionWorkflow
{
    public function __construct(private VersionDiff $diff) {}

    public static function canView(User $user, Article $article): bool
    {
        if (!$user->can('access Knowledge')) {
            return false;
        }
        if ((int) $article->author_id === (int) $user->getKey() && $user->can('knowledge.articles.write')) {
            return true;
        }
        return $user->can('knowledge.articles.approve') || $user->can('knowledge.articles.publish');
    }

    public function accessibleArticle(User $user, int $articleId): Article
    {
        abort_unless($user->can('access Knowledge'), 403);
        $article = Article::query()->whereKey($articleId)->firstOrFail();
        abort_unless(self::canView($user, $article), 403);
        return $article;
    }

    /**
     * Đọc danh sách nguồn tham chiếu của một phiên bản bất kỳ thuộc đúng bài viết.
     */
    public static function sourcesForVersion(int $articleId, int $versionId): array
    {
        $out = ['links' => [], 'files' => []];
        $rows = DB::table('knowledge_version_sources as s')
            ->leftJoin('knowledge_draft_files as f', function ($join) {
                $join->on('s.file_id', '=', 'f.id')->on('s.article_id', '=', 'f.article_id');
            })
            ->where('s.article_id', $articleId)
            ->where('s.version_id', $versionId)
            ->orderBy('s.id')
            ->get(['s.id', 's.url', 'f.id as file_id', 'f.filename', 'f.bytes', 'f.sha256']);

        foreach ($rows as $row) {
            if ($row->file_id !== null) {
                $out['files'][] = (array) $row;
            } elseif (is_string($row->url) && str_starts_with($row->url, 'https://')) {
                $out['links'][] = $row->url;
            }
        }
        return $out;
    }

    /**
     * Toàn bộ lịch sử phiên bản và các lượt phê duyệt của một bài viết (KNW-AC-04).
     */
    public function history(User $user, int $articleId): array
    {
        $article = $this->accessibleArticle($user, $articleId);

        $versions = ArticleVersion::query()
            ->where('article_id', $article->id)
            ->orderByDesc('version_number')
            ->get();

        $approvalsByVersion = Approval::query()
            ->where('article_id', $article->id)
            ->orderByDesc('id')
            ->get()
            ->groupBy('version_id');

        $pendingApproval = Approval::query()
            ->where('article_id', $article->id)
            ->where('decision', 'pending')
            ->first();

        $userIds = $versions->pluck('created_by')
            ->merge([$article->author_id])
            ->merge($approvalsByVersion->flatten()->pluck('submitted_by'))
            ->merge($approvalsByVersion->flatten()->pluck('reviewer_id'))
            ->filter()
            ->unique()
            ->values();

        $users = DB::table('users')->whereIn('id', $userIds)->pluck('name', 'id');
        $category = $article->category_id
            ? DB::table('knowledge_categories')->where('id', $article->category_id)->value('name')
            : null;

        return [
            'article' => $article,
            'category' => $category,
            'versions' => $versions,
            'approvalsByVersion' => $approvalsByVersion,
            'pendingApproval' => $pendingApproval,
            'users' => $users,
        ];
    }

    /**
     * Đối chiếu 2 phiên bản thuộc cùng một bài viết.
     */
    public function compare(User $user, int $articleId, int $fromVersionId, int $toVersionId): array
    {
        $article = $this->accessibleArticle($user, $articleId);

        $from = ArticleVersion::query()
            ->where('article_id', $article->id)
            ->whereKey($fromVersionId)
            ->firstOrFail();

        $to = ArticleVersion::query()
            ->where('article_id', $article->id)
            ->whereKey($toVersionId)
            ->firstOrFail();

        $fromSources = self::sourcesForVersion($article->id, $from->id);
        $toSources = self::sourcesForVersion($article->id, $to->id);

        return [
            'article' => $article,
            'from' => $from,
            'to' => $to,
            'diff' => $this->diff->compare($from, $to, $fromSources, $toSources),
        ];
    }

    /**
     * Khôi phục một phiên bản cũ bằng cách tạo phiên bản nháp mới (KNW-MF-04 / KNW-AC-04).
     * Không chỉnh sửa bản cũ và không tự động thay thế bản đang công bố.
     */
    public function restore(User $author, int $articleId, int $sourceVersionId, array $input): ArticleVersion
    {
        abort_unless(DraftWorkflow::allowed($author), 403);

        if (is_string($input['change_reason'] ?? null)) {
            $input['change_reason'] = trim(str_replace(["\r\n", "\r"], "\n", $input['change_reason']));
        }

        $data = Validator::make($input, [
            'change_reason' => ['required', 'string', 'min:3', 'max:500'],
            'expected_draft_version_id' => ['required', 'integer', 'min:0'],
            'expected_published_version_id' => ['required', 'integer', 'min:0'],
        ], [
            'change_reason.required' => 'Hãy ghi lý do khôi phục phiên bản.',
            'change_reason.min' => 'Lý do khôi phục cần tối thiểu :min ký tự.',
        ])->validate();

        $actorId = (int) $author->getKey();

        return DB::transaction(function () use ($actorId, $articleId, $sourceVersionId, $data) {
            $article = Article::query()
                ->whereKey($articleId)
                ->where('author_id', $actorId)
                ->lockForUpdate()
                ->firstOrFail();

            // Sau khi công bố, draft có thể trở về null. Kiểm tra cả hai con trỏ.
            abort_if((int) $article->draft_version_id !== (int) $data['expected_draft_version_id']
                || (int) $article->published_version_id !== (int) $data['expected_published_version_id'],
                409, 'Bản nháp hoặc bản công bố đã đổi. Hãy tải lại lịch sử.');
            abort_if($article->status === 'archived', 409, 'Bài đã lưu trữ.');

            abort_if(
                Approval::query()->where('article_id', $article->id)->where('decision', 'pending')->exists(),
                409,
                'Bài viết đang chờ phê duyệt, không thể khôi phục phiên bản lúc này.'
            );

            $sourceVersion = ArticleVersion::query()
                ->where('article_id', $article->id)
                ->whereKey($sourceVersionId)
                ->firstOrFail();

            if ($article->category_id !== null) {
                $activeCategory = DB::table('knowledge_categories')
                    ->where('id', $article->category_id)
                    ->where('is_active', true)
                    ->sharedLock()
                    ->exists();
                if (!$activeCategory) {
                    throw ValidationException::withMessages(['category_id' => 'Danh mục của bài viết không còn hoạt động.']);
                }
            }

            $sources = self::sourcesForVersion($article->id, $sourceVersion->id);

            $newVersion = new ArticleVersion();
            $newVersion->article_id = $article->id;
            $newVersion->version_number = 1 + (int) ArticleVersion::query()
                ->where('article_id', $article->id)
                ->max('version_number');
            $newVersion->title = $sourceVersion->title;
            $newVersion->content = $sourceVersion->content;
            $newVersion->snapshot_hash = DraftSources::snapshot([
                'category_id' => $article->category_id,
                'title' => $sourceVersion->title,
                'content' => $sourceVersion->content,
            ], $sources);
            $newVersion->change_reason = $data['change_reason'];
            $newVersion->restored_from_version_id = $sourceVersion->id;
            $newVersion->created_by = $actorId;
            $newVersion->status = 'draft';
            $newVersion->saveOrFail();

            // Tái sử dụng file_id sẵn có trong knowledge_draft_files, không nhân bản nhị phân.
            DraftSources::store($article->id, $newVersion->id, $actorId, $sources, []);

            $article->draft_version_id = $newVersion->id;
            if ($article->published_version_id === null) {
                $article->status = 'draft';
            }
            $article->saveOrFail();

            return $newVersion;
        }, 3);
    }
}
