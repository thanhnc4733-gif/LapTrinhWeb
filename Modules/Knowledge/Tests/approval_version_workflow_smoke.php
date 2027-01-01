<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Models\Approval;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\ArticleVersion;
use Modules\Knowledge\Services\ApprovalWorkflow;
use Modules\Knowledge\Services\DraftWorkflow;
use Modules\Knowledge\Services\VersionDiff;
use Modules\Knowledge\Services\VersionWorkflow;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function knwAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: '.$message);
    }
}

function knwExpectHttp(int $expectedStatus, callable $callback, string $label): void
{
    try {
        $callback();
    } catch (HttpExceptionInterface $e) {
        knwAssert(
            $e->getStatusCode() === $expectedStatus,
            "{$label} (kỳ vọng HTTP {$expectedStatus}, nhận HTTP {$e->getStatusCode()}: {$e->getMessage()})"
        );
        return;
    }

    throw new RuntimeException("FAIL: {$label} (không phát sinh HTTP {$expectedStatus})");
}

function knwExpectValidation(callable $callback, string $label): void
{
    try {
        $callback();
    } catch (ValidationException) {
        return;
    }

    throw new RuntimeException("FAIL: {$label} (không phát sinh lỗi validation)");
}

DB::beginTransaction();

try {
    $suffix = Str::lower(Str::random(8));
    $makeUser = static function (string $name, string $role) use ($suffix): User {
        $id = DB::table('users')->insertGetId([
            'name' => $name,
            'email' => "knw_{$role}_{$suffix}@example.test",
            'password' => password_hash('smoke-only-not-used', PASSWORD_BCRYPT),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return User::query()->findOrFail($id);
    };

    $author = $makeUser('Smoke Author', 'author');
    $reviewer = $makeUser('Smoke Reviewer', 'reviewer');
    $publisher = $makeUser('Smoke Publisher', 'publisher');
    $stranger = $makeUser('Smoke Stranger', 'stranger');

    // Gán quyền kiểm thử tạm trong bộ nhớ cho 4 tài khoản ảo (không ghi bảng phân quyền hệ thống).
    $abilityMap = [
        (int) $author->id => ['access Knowledge', 'knowledge.articles.write', 'knowledge.articles.approve'],
        (int) $reviewer->id => ['access Knowledge', 'knowledge.articles.approve'],
        (int) $publisher->id => ['access Knowledge', 'knowledge.articles.publish'],
        (int) $stranger->id => ['access Knowledge'],
    ];

    Gate::before(static function (User $user, string $ability) use ($abilityMap): ?bool {
        $uid = (int) $user->getKey();
        if (!array_key_exists($uid, $abilityMap)) {
            return null;
        }
        return in_array($ability, $abilityMap[$uid], true);
    });

    $categoryId = DB::table('knowledge_categories')->insertGetId([
        'name' => 'Smoke Category '.$suffix,
        'slug' => 'smoke-category-'.$suffix,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $draftWorkflow = new DraftWorkflow();
    $approvalWorkflow = new ApprovalWorkflow();
    $versionWorkflow = new VersionWorkflow(new VersionDiff());

    // 1. Tạo v1 và chỉnh sửa thành v2 qua DraftWorkflow của Tuần 2
    [$articleId] = $draftWorkflow->save($author, null, [
        'request_key' => (string) Str::uuid(),
        'category_id' => $categoryId,
        'title' => 'Quy trình sao lưu v1',
        'content' => "Bước 1: Kiểm tra ổ đĩa\nBước 2: Sao lưu dữ liệu",
        'source_urls' => 'https://example.com/policy-v1',
    ]);
    $v1 = ArticleVersion::query()->where('article_id', $articleId)->where('version_number', 1)->firstOrFail();

    $draftWorkflow->save($author, $articleId, [
        'request_key' => (string) Str::uuid(),
        'base_version_id' => $v1->id,
        'category_id' => $categoryId,
        'title' => 'Quy trình sao lưu v2',
        'content' => "Bước 1: Kiểm tra ổ đĩa\nBước 2: Sao lưu dữ liệu\nBước 3: Đối soát bản sao",
        'change_reason' => 'Bổ sung bước đối soát',
        'source_urls' => "https://example.com/policy-v1\nhttps://example.com/policy-v2",
    ]);
    $v2 = ArticleVersion::query()->where('article_id', $articleId)->where('version_number', 2)->firstOrFail();

    // 2. Gửi duyệt v2 + kiểm tra chống gửi trùng (idempotency) + chống xung đột (409)
    $submitKey1 = (string) Str::uuid();
    [$approval1, $isReplay] = $approvalWorkflow->submit($author, $articleId, [
        'idempotency_key' => $submitKey1,
        'base_version_id' => $v2->id,
        'comment' => 'Nhờ rà soát v2',
    ]);
    knwAssert(!$isReplay && $approval1->decision === 'pending', 'Gửi duyệt v2 lần đầu phải tạo pending');
    knwAssert(ArticleVersion::query()->findOrFail($v2->id)->status === 'pending_review', 'v2 phải sang pending_review');

    // Gửi lặp cùng mã + cùng phiên bản -> không tạo bản ghi mới
    [$approvalReplay, $isReplay2] = $approvalWorkflow->submit($author, $articleId, [
        'idempotency_key' => $submitKey1,
        'base_version_id' => $v2->id,
    ]);
    knwAssert($isReplay2 && (int) $approvalReplay->id === (int) $approval1->id, 'Replay cùng idempotency_key phải trả đúng bản ghi cũ');

    // Dùng lại mã cũ cho phiên bản khác -> 409
    knwExpectHttp(409, fn () => $approvalWorkflow->submit($author, $articleId, [
        'idempotency_key' => $submitKey1,
        'base_version_id' => $v1->id,
    ]), 'Dùng lại idempotency_key cho version khác phải trả 409');

    // Khi đang chờ duyệt: chặn sửa nháp (409 hoặc chặn truy cập bản nháp) và chặn khôi phục (409)
    try {
        $draftWorkflow->save($author, $articleId, [
            'request_key' => (string) Str::uuid(),
            'base_version_id' => $v2->id,
            'category_id' => $categoryId,
            'title' => 'Sửa lén khi chờ duyệt',
            'content' => 'Nội dung mới',
            'change_reason' => 'Thử sửa',
        ]);
        throw new \RuntimeException('Chặn sửa nháp khi đang pending: không được phép lưu');
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        // DraftWorkflow chặn mở bản nháp khi bài đã chuyển sang pending_review
    } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
        knwAssert($e->getStatusCode() === 409, 'Chặn sửa nháp khi đang pending phải trả 409');
    }

    knwExpectHttp(409, fn () => $versionWorkflow->restore($author, $articleId, $v1->id, [
        'change_reason' => 'Thử khôi phục khi đang chờ duyệt',
        'expected_draft_version_id' => $v2->id, 'expected_published_version_id' => 0,
    ]), 'Chặn khôi phục khi đang pending');

    // 3. Tác giả hủy yêu cầu duyệt -> quay về trạng thái draft
    knwExpectHttp(403, fn () => $approvalWorkflow->cancel($reviewer, $approval1->id), 'Người khác không được hủy yêu cầu của tác giả');
    knwExpectValidation(fn () => $approvalWorkflow->cancel($author, $approval1->id), 'Hủy cần lý do');
    $cancelled = $approvalWorkflow->cancel($author, $approval1->id, ['cancel_reason' => 'Bổ sung hồ sơ']);
    knwAssert(str_contains($cancelled->fresh()->comment, 'Bổ sung hồ sơ'), 'Phải lưu lý do hủy');
    knwAssert($cancelled->decision === 'cancelled', 'Yêu cầu sau khi hủy phải ở trạng thái cancelled');
    knwAssert(ArticleVersion::query()->findOrFail($v2->id)->status === 'draft', 'v2 sau khi hủy duyệt phải quay về draft');

    // Gửi duyệt bản cũ v1 thay vì draft hiện hành v2 -> 409
    knwExpectHttp(409, fn () => $approvalWorkflow->submit($author, $articleId, [
        'idempotency_key' => (string) Str::uuid(),
        'base_version_id' => $v1->id,
    ]), 'Gửi duyệt phiên bản cũ không khớp draft_version_id phải trả 409');

    // 4. Gửi duyệt lại v2 -> chặn tác giả tự duyệt -> người duyệt từ chối kèm lý do
    [$approval2] = $approvalWorkflow->submit($author, $articleId, [
        'idempotency_key' => (string) Str::uuid(),
        'base_version_id' => $v2->id,
    ]);

    knwExpectHttp(403, fn () => $approvalWorkflow->decide($author, $approval2->id, 'approved', [
        'comment' => 'Tự duyệt',
    ]), 'Tác giả dù có quyền approve vẫn bị chặn tự duyệt (403)');

    knwExpectHttp(403, fn () => $approvalWorkflow->decide($stranger, $approval2->id, 'approved', []),
        'Tài khoản không có quyền approve bị chặn (403)');

    knwExpectValidation(fn () => $approvalWorkflow->decide($reviewer, $approval2->id, 'rejected', [
        'comment' => '',
    ]), 'Từ chối bắt buộc nhập lý do');

    $rejected = $approvalWorkflow->decide($reviewer, $approval2->id, 'rejected', [
        'comment' => 'Cần chuẩn hóa lại quy trình theo v1 trước.',
        'expected_snapshot_hash' => $v2->snapshot_hash,
    ]);
    knwAssert($rejected->decision === 'rejected' && (int) $rejected->reviewer_id === (int) $reviewer->id, 'Từ chối phải lưu reviewer_id');
    knwAssert(ArticleVersion::query()->findOrFail($v2->id)->status === 'rejected', 'v2 phải sang trạng thái rejected');

    // 5. Đối chiếu phiên bản v1 vs v2 (KNW-MF-04)
    knwExpectHttp(403, fn () => $versionWorkflow->compare($stranger, $articleId, $v1->id, $v2->id),
        'Người không có quyền bị chặn đối chiếu phiên bản');

    knwAssert((int) $draftWorkflow->own($author, $articleId)->draft_version_id === (int) $v2->id,
        'Tác giả mở được bản bị từ chối để sửa');
    knwExpectValidation(fn () => $versionWorkflow->restore($author, $articleId, $v1->id, [
        'change_reason' => 'Thiếu phiên bản',
    ]), 'Không được bỏ qua kiểm tra phiên bản khôi phục');
    $cmp = $versionWorkflow->compare($reviewer, $articleId, $v1->id, $v2->id);
    knwAssert($cmp['diff']['title_changed'] === true, 'Đối chiếu phải phát hiện đổi tiêu đề');
    knwAssert($cmp['diff']['stats']['added'] === 1 && $cmp['diff']['stats']['removed'] === 0, 'Đối chiếu dòng nội dung v1 -> v2 phải chính xác');
    knwAssert($cmp['diff']['sources']['links']['added'] === ['https://example.com/policy-v2'], 'Đối chiếu nguồn phải phát hiện liên kết thêm mới');

    // 6. Khôi phục v1 thành bản nháp mới v3 (KNW-AC-04: không sửa v1/v2, giữ nguồn v1)
    knwExpectHttp(409, fn () => $versionWorkflow->restore($author, $articleId, $v1->id, [
        'change_reason' => 'Thử sai draft hiện hành',
        'expected_draft_version_id' => $v1->id, 'expected_published_version_id' => 0,
    ]), 'Sai expected_draft_version_id khi khôi phục phải trả 409');

    $v3 = $versionWorkflow->restore($author, $articleId, $v1->id, [
        'change_reason' => 'Khôi phục về v1 theo góp ý người duyệt',
        'expected_draft_version_id' => $v2->id, 'expected_published_version_id' => 0,
    ]);
    knwAssert((int) $v3->version_number === 3 && $v3->status === 'draft', 'Khôi phục phải tạo phiên bản nháp mới v3');
    knwAssert((int) $v3->restored_from_version_id === (int) $v1->id, 'v3 phải lưu vết restored_from_version_id = v1');
    knwAssert($v3->title === $v1->title && $v3->content === $v1->content, 'Nội dung v3 phải khớp v1');
    knwAssert(VersionWorkflow::sourcesForVersion($articleId, $v3->id)['links'] === ['https://example.com/policy-v1'],
        'Khôi phục phải giữ đúng nguồn tham chiếu của v1');
    knwAssert(ArticleVersion::query()->findOrFail($v1->id)->status === 'draft', 'v1 gốc không bị ghi đè');

    // 7. Gửi duyệt, phê duyệt và công bố v3 (KNW-AC-02)
    [$approval3] = $approvalWorkflow->submit($author, $articleId, [
        'idempotency_key' => (string) Str::uuid(),
        'base_version_id' => $v3->id,
    ]);

    knwExpectHttp(409, fn () => $approvalWorkflow->decide($reviewer, $approval3->id, 'approved', [
        'expected_snapshot_hash' => str_repeat('0', 64),
    ]), 'Sai expected_snapshot_hash khi duyệt phải trả 409');

    knwExpectHttp(409, fn () => $approvalWorkflow->decide($reviewer, $approval3->id, 'approved', []),
        'Thiếu mã phiên bản khi duyệt');
    $approved3 = $approvalWorkflow->decide($reviewer, $approval3->id, 'approved', [
        'comment' => 'Đạt yêu cầu công bố',
        'expected_snapshot_hash' => $v3->snapshot_hash,
    ]);
    knwAssert($approved3->decision === 'approved', 'approval3 phải ở trạng thái approved');

    knwExpectHttp(403, fn () => $approvalWorkflow->publish($author, $articleId, $v3->id),
        'Tác giả không có quyền publish bị chặn (403)');
    knwExpectHttp(409, fn () => $approvalWorkflow->publish($publisher, $articleId, $v2->id),
        'Không được công bố phiên bản bị từ chối/chưa duyệt (409)');

    knwExpectHttp(409, fn () => $approvalWorkflow->publish($publisher, $articleId, $v3->id),
        'Thiếu mã phiên bản khi công bố');
    DB::table('knowledge_article_versions')->where('id', $v3->id)->update(['title' => 'Đã thay đổi']);
    knwExpectHttp(409, fn () => $approvalWorkflow->publish($publisher, $articleId, $v3->id,
        ['expected_snapshot_hash' => $v3->snapshot_hash]), 'Dữ liệu đã khác mã snapshot');
    DB::table('knowledge_article_versions')->where('id', $v3->id)->update(['title' => $v3->title]);
    $publishedV3 = $approvalWorkflow->publish($publisher, $articleId, $v3->id, [
        'expected_snapshot_hash' => $v3->snapshot_hash,
    ]);
    $articleAfterV3 = Article::query()->findOrFail($articleId);
    knwAssert($publishedV3->status === 'published' && $publishedV3->published_at !== null, 'v3 phải sang published và có published_at');
    knwAssert((int) $articleAfterV3->published_version_id === (int) $v3->id && $articleAfterV3->draft_version_id === null,
        'Article phải trỏ published_version_id về v3 và xóa draft_version_id');

    // 8. Khôi phục v2 sau khi đã có bản công bố -> công bố v4 -> v3 chuyển sang superseded
    $v4 = $versionWorkflow->restore($author, $articleId, $v2->id, [
        'change_reason' => 'Khôi phục v2 để chuẩn bị bản cập nhật tiếp theo',
        'expected_draft_version_id' => 0, 'expected_published_version_id' => $v3->id,
    ]);
    $articleWithDraftV4 = Article::query()->findOrFail($articleId);
    knwAssert((int) $articleWithDraftV4->published_version_id === (int) $v3->id && $articleWithDraftV4->status === 'published',
        'Tạo nháp mới từ khôi phục không được thay thế bản đang công bố v3');

    [$approval4] = $approvalWorkflow->submit($author, $articleId, [
        'idempotency_key' => (string) Str::uuid(),
        'base_version_id' => $v4->id,
    ]);
    $approvalWorkflow->decide($reviewer, $approval4->id, 'approved', ['comment' => 'Duyệt v4', 'expected_snapshot_hash' => $v4->snapshot_hash]);
    $approvalWorkflow->publish($publisher, $articleId, $v4->id, ['expected_snapshot_hash' => $v4->snapshot_hash]);

    knwAssert(ArticleVersion::query()->findOrFail($v3->id)->status === 'superseded', 'Bản công bố cũ v3 phải chuyển sang superseded');
    knwAssert(ArticleVersion::query()->findOrFail($v4->id)->status === 'published', 'v4 phải ở trạng thái published');
    knwAssert((int) Article::query()->findOrFail($articleId)->published_version_id === (int) $v4->id,
        'Article phải cập nhật published_version_id sang v4');

    // Một bài đang công bố vẫn có thể có nháp riêng, không thay đổi bản độc giả đang đọc.
    knwExpectHttp(409, fn () => $versionWorkflow->restore($author, $articleId, $v2->id, [
        'change_reason' => 'Thử thẻ cũ trước lúc công bố',
        'expected_draft_version_id' => 0, 'expected_published_version_id' => $v3->id,
    ]), 'Phát hiện phiên bản công bố đã đổi kể cả khi không có nháp');
    $v5 = $versionWorkflow->restore($author, $articleId, $v1->id, [
        'change_reason' => 'Tạo nháp mới',
        'expected_draft_version_id' => 0, 'expected_published_version_id' => $v4->id,
    ]);
    $draftWorkflow->save($author, $articleId, [
        'request_key' => (string) Str::uuid(), 'base_version_id' => $v5->id,
        'category_id' => $categoryId, 'title' => 'Bản sửa v6',
        'content' => 'Nội dung chỉ tác giả đang sửa', 'change_reason' => 'Sửa sau công bố',
    ]);
    $latest = Article::query()->findOrFail($articleId);
    knwAssert($latest->status === 'published' && (int) $latest->published_version_id === (int) $v4->id
        && (int) $latest->draftVersion->version_number === 6, 'Sửa nháp phải giữ bản công bố');
    $draftTemplate = file_get_contents(__DIR__.'/../Resources/views/articles/draft-show.blade.php');
    knwAssert(substr_count($draftTemplate, '@extends(') === 1
        && substr_count($draftTemplate, 'knowledge.approvals.submit') === 1, 'Chỉ có một layout và một form gửi');
    echo "APPROVAL VERSION WORKFLOW SMOKE OK\n";
} finally {
    DB::rollBack();
}
