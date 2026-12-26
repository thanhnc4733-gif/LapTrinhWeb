<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Knowledge\Models\Approval;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\ArticleVersion;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!$app->environment('local', 'testing') || DB::transactionLevel() !== 0) {
    fwrite(STDERR, "STOP: Can moi truong local/testing va ket noi rieng.\n");
    exit(1);
}

$check = static function (bool $ok, string $label): void {
    if (!$ok) {
        throw new RuntimeException('FAIL: '.$label);
    }
    echo 'PASS: '.$label.PHP_EOL;
};

// Mỗi ca âm dùng một savepoint để PostgreSQL cũng có thể chạy ca tiếp theo.
// Chỉ chấp nhận đúng loại lỗi toàn vẹn và đúng tên ràng buộc dự kiến.
$blocked = static function (string $constraint, callable $operation) use ($check): void {
    try {
        DB::transaction($operation);
    } catch (QueryException $e) {
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());
        if (!str_starts_with($state, '23') || !str_contains(strtolower($e->getMessage()), $constraint)) {
            throw $e;
        }
        $check(true, 'blocked '.$constraint);
        return;
    }
    throw new RuntimeException('FAIL: missing guard '.$constraint);
};

$user = User::query()->orderBy('id')->firstOrFail();
$token = 'knw-test-'.bin2hex(random_bytes(12));
$makeArticle = static function () use ($user): Article {
    $article = new Article();
    $article->author_id = $user->getKey();
    $article->status = 'draft';
    $article->saveOrFail();
    return $article;
};
$makeVersion = static function (Article $article, int $number, ?ArticleVersion $source = null) use ($user, $token): ArticleVersion {
    $version = new ArticleVersion();
    $version->article_id = $article->id;
    $version->version_number = $number;
    $version->title = $token;
    $version->content = $source?->content ?? 'Noi dung '.$number;
    $version->change_reason = $source ? 'Restore test' : 'Edit test';
    $version->restored_from_version_id = $source?->id;
    $version->created_by = $user->id;
    $version->saveOrFail();
    return $version;
};
$request = static function (Article $article, ArticleVersion $version, ?string $key) use ($user): Approval {
    $row = new Approval();
    $row->article_id = $article->id;
    $row->version_id = $version->id;
    $row->submitted_by = $user->id;
    $row->idempotency_key = $key;
    $row->saveOrFail();
    return $row;
};

DB::beginTransaction();
try {
    $a = $makeArticle();
    $b = $makeArticle();
    $v1 = $makeVersion($a, 1);
    $v2 = $makeVersion($a, 2);
    $other = $makeVersion($b, 1);
    $check($a->versions()->count() === 2 && $other->article->is($b), 'version numbering per article');
    $blocked('knw_article_version_unique', fn () => $makeVersion($a, 2));

    // Dữ liệu giả lập, không gọi nghiệp vụ duyệt/công bố.
    $v1->status = 'published';
    $v1->published_at = now();
    $v1->saveOrFail();
    $v2->status = 'pending_review';
    $v2->saveOrFail();
    $a->published_version_id = $v1->id;
    $a->draft_version_id = $v2->id;
    $a->saveOrFail();
    $a->refresh();
    $check($a->draftVersion->is($v2) && $a->publishedVersion->is($v1), 'draft and published relations');

    $pending = $request($a, $v2, $token)->refresh();
    $check($pending->decision === 'pending' && $pending->reviewer_id === null
        && $pending->article->is($a) && $pending->version->is($v2)
        && $pending->submitter->is($user) && $v2->creator->is($user)
        && $a->approvals()->count() === 1 && $v2->approvals()->count() === 1, 'approval relations');
    $blocked('knw_request_user_uq', fn () => $request($a, $v2, $token));
    $blocked('idempotency_key', fn () => $request($a, $v2, null));
    $blocked('knw_approval_fk', fn () => $request($a, $other, $token.'-cross'));
    $check($a->approvals()->count() === 1, 'no extra approval');

    foreach (['draft', 'published'] as $kind) {
        $blocked('knw_'.$kind.'_fk', fn () => DB::table('knowledge_articles')
            ->where('id', $a->id)->update([$kind.'_version_id' => $other->id]));
    }
    $blocked('knw_restore_fk', fn () => $makeVersion($a, 3, $other));
    $missing = (int) ArticleVersion::query()->max('id') + 1;
    $blocked('knw_restore_fk', fn () => DB::table('knowledge_article_versions')
        ->where('id', $v2->id)->update(['restored_from_version_id' => $missing]));

    $v3 = $makeVersion($a, 3, $v1);
    $check($v3->restoredFrom->is($v1) && $v3->id !== $v1->id
        && $a->versions()->count() === 3 && $a->fresh()->publishedVersion->is($v1)
        && $v1->fresh()->content === 'Noi dung 1', 'new revision preserves published version');
} finally {
    DB::rollBack();
}

$check(!Article::query()->whereIn('id', [$a->id, $b->id])->exists()
    && !ArticleVersion::query()->where('title', $token)->exists()
    && !Approval::query()->where('idempotency_key', $token)->exists(), 'rollback');
echo "PASS: KNW PR5 smoke\n";
