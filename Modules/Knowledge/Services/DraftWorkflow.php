<?php

namespace Modules\Knowledge\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\ArticleVersion;

final class DraftWorkflow
{
    public static function allowed(User $user): bool
    {
        return $user->can('access Knowledge') && $user->can('knowledge.articles.write');
    }

    public function own(User $user, int $id, bool $lock = false): Article
    {
        abort_unless(self::allowed($user), 403);
        $q = Article::query()->whereKey($id)->where('author_id', $user->getKey())
            ->whereIn('status', ['draft', 'rejected', 'published'])->whereNotNull('draft_version_id');
        if ($lock) {
            $q->lockForUpdate();
        }
        $article = $q->firstOrFail();
        $version = ArticleVersion::query()->where('article_id', $id)
            ->whereKey($article->draft_version_id)->whereIn('status', ['draft', 'rejected'])->firstOrFail();
        return $article->setRelation('draftVersion', $version);
    }

    public function validateForm(User $user, ?int $id, array $input): array
    {
        abort_unless(self::allowed($user), 403);
        if ($id !== null) {
            $this->own($user, $id);
        }
        foreach (['title', 'content', 'change_reason'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = trim(str_replace(["\r\n", "\r"], "\n", $input[$field]));
            }
        }
        $data = Validator::make($input, [
            'request_key' => ['required', 'uuid'],
            'base_version_id' => $id === null ? ['prohibited'] : ['required', 'integer', 'min:1'],
            'category_id' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:50000'],
            'change_reason' => $id === null ? ['prohibited'] : ['required', 'string', 'max:500'],
        ], [
            'title.required' => 'Hãy nhập tiêu đề.',
            'content.required' => 'Hãy nhập nội dung.',
            'change_reason.required' => 'Hãy ghi lý do sửa bài.',
            'category_id.required' => 'Hãy chọn danh mục.',
            'max' => 'Trường :attribute vượt quá :max ký tự.',
        ])->validate();
        return [
            // Cùng một mã lưu nhưng đổi URL hoặc nội dung tệp vẫn phải báo xung đột.
            'sources' => DraftSources::parse($input),
            'request_key' => strtolower($data['request_key']),
            'base_version_id' => $id === null ? null : (int) $data['base_version_id'],
            'category_id' => (int) $data['category_id'],
            'title' => $data['title'],
            'content' => $data['content'],
            'change_reason' => $id === null ? null : $data['change_reason'],
        ];
    }

    public function checkCategory(int $category, bool $lock = false): void
    {
        $q = DB::table('knowledge_categories')->where('id', $category)->where('is_active', true);
        if ($lock) {
            $q->sharedLock();
        }
        if (!$q->first(['id'])) {
            throw ValidationException::withMessages(['category_id' => 'Danh mục không còn hoạt động.']);
        }
    }

    public function save(User $user, ?int $id, array $input): array
    {
        $data = $this->validateForm($user, $id, $input);
        $actor = $user->getKey();
        $uploads = array_values($input['attachments'] ?? []);
        $hash = hash('sha256', json_encode([$id, $data], JSON_THROW_ON_ERROR));
        $replay = function () use ($actor, $data, $hash, $user): ?array {
            $row = DB::table('knowledge_draft_events')->where('actor_id', $actor)
                ->where('request_key', $data['request_key'])->first();
            if (!$row) {
                return null;
            }
            abort_unless(hash_equals($row->payload_hash, $hash), 409, 'Mã lưu đã dùng cho nội dung khác.');
            $this->own($user, (int) $row->article_id);
            return [(int) $row->article_id, true];
        };

        try {
            return DB::transaction(function () use ($user, $id, $actor, $data, $hash, $replay, $uploads) {
                $article = $id === null ? new Article() : $this->own($user, $id, true);
                if ($prior = $replay()) {
                    return $prior;
                }
                if ($id !== null) {
                    abort_if((int) $article->draft_version_id !== $data['base_version_id'], 409,
                        'Đã có phiên bản mới. Hãy mở lại bản nháp trước khi sửa.');
                    abort_if(DB::table('knowledge_approvals')->where('article_id', $id)
                        ->where('decision', 'pending')->exists(), 409, 'Bài đang chờ duyệt.');
                }
                // Danh mục hiện dùng chung ở cấp bài. Tránh đổi phạm vi của bản đang công bố.
                if ($article->published_version_id !== null && (int) $article->category_id !== $data['category_id']) {
                    throw ValidationException::withMessages(['category_id' => 'Hãy giữ danh mục của bản đang công bố.']);
                }
                $this->checkCategory($data['category_id'], true);
                // Đọc tệp từ phiên bản đã khóa, sau khi đã kiểm tra xung đột 409.
                $sources = DraftSources::merge(DraftSources::current($id === null ? null : $article), $data['sources']);
                $article->author_id = $actor;
                $article->category_id = $data['category_id'];
                $article->status = $article->published_version_id === null ? 'draft' : 'published';
                if ($id === null) {
                    $article->saveOrFail();
                }
                $version = new ArticleVersion();
                $version->article_id = $article->id;
                $version->version_number = $id === null ? 1 :
                    1 + (int) ArticleVersion::query()->where('article_id', $id)->max('version_number');
                $version->title = $data['title'];
                $version->content = $data['content'];
                $version->snapshot_hash = DraftSources::snapshot($data, $sources);
                $version->change_reason = $data['change_reason'];
                $version->created_by = $actor;
                $version->status = 'draft';
                $version->saveOrFail();
                // Không tác động tới dữ liệu nguồn của phiên bản cũ.
                DraftSources::store($article->id, $version->id, $actor, $sources, $uploads);
                $article->draft_version_id = $version->id;
                $article->saveOrFail();
                DB::table('knowledge_draft_events')->insert([
                    'actor_id' => $actor, 'request_key' => $data['request_key'], 'payload_hash' => $hash,
                    'article_id' => $article->id, 'version_id' => $version->id,
                    'base_version_id' => $data['base_version_id'], 'category_id' => $data['category_id'],
                    'event_type' => $id === null ? 'draft.created' : 'draft.revised', 'created_at' => now(),
                ]);
                return [(int) $article->id, false];
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            return $replay() ?? throw $e;
        }
    }
}
