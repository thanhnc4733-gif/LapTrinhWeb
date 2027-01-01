<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Modules\Knowledge\Http\Controllers\DraftController;
use Modules\Knowledge\Services\DraftMarkdown;
use Modules\Knowledge\Services\DraftWorkflow;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (!$app->environment('local', 'testing') || DB::transactionLevel() !== 0 ||
    DB::connection()->getDriverName() !== 'mysql' || DB::connection()->getConfig('host') !== 'db_mysql' ||
    DB::connection()->getDatabaseName() !== 'erp_core') {
    throw new RuntimeException('STOP: expected local Compose MySQL db_mysql / erp_core');
}
$check = static function (bool $ok, string $label) {
    if (!$ok) {
        throw new RuntimeException('FAIL: '.$label);
    }
    echo 'PASS: '.$label.PHP_EOL;
};
$reject = static function (int $code, callable $fn, string $label) use ($check) {
    try {
        $fn();
    } catch (ModelNotFoundException $e) {
        $check($code === 404, $label);
        return;
    } catch (ValidationException $e) {
        $check($code === 422, $label);
        return;
    } catch (HttpExceptionInterface $e) {
        $check($code === $e->getStatusCode(), $label);
        return;
    }
    throw new RuntimeException('FAIL: '.$label);
};
$flow = app(DraftWorkflow::class);
$controller = app(DraftController::class);
$key = static fn () => (string) Str::uuid();
$actor = User::query()->where('is_super_admin', true)->firstOrFail();
auth()->setUser($actor);
view()->share('errors', new ViewErrorBag());
$req = static function (User $user, array $fields = []) {
    $request = Request::create('/modules/knowledge/articles', 'POST', $fields);
    $request->setUserResolver(fn () => $user);
    return $request;
};
foreach (['create', 'store', 'show', 'edit', 'update'] as $route) {
    $registered = app('router')->getRoutes()->getByName('knowledge.drafts.'.$route);
    $check($registered && in_array('can:knowledge.articles.write', $registered->middleware(), true), $route.' registered with write permission');
}
$check(str_ends_with(route('knowledge.drafts.create', [], false), '/modules/knowledge/articles/create'), 'create URL');
DB::beginTransaction();
try {
    $category = DB::table('knowledge_categories')->insertGetId([
        'name' => 'KNW Smoke', 'slug' => 'knw-test-'.$key(), 'is_active' => true,
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $other = new User();
    $other->name = 'KNW Test';
    $other->email = $key().'@example.invalid';
    $other->password = Str::random(40);
    $other->is_super_admin = false;
    $other->saveOrFail();
    $input = ['category_id' => $category, 'request_key' => $key(), 'title' => 'Bài thử',
        'content' => "## Vi du\n\n- mot\n- hai", 'author_id' => $other->id, 'status' => 'published'];
    $before = DB::table('knowledge_articles')->count();
    $reject(403, fn () => $flow->save($other, null, $input), 'no write permission');
    $reject(422, fn () => $flow->save($actor, null, ['title' => ' '] + $input), 'empty title');
    $check(str_contains($controller->form($req($actor))->getContent(), 'KNW Smoke'), 'render form');
    $preview = $controller->submit($req($actor, ['action' => 'preview'] + $input));
    $check(str_contains($preview->getContent(), '<h2>Vi du</h2>') &&
        DB::table('knowledge_articles')->count() === $before, 'preview without creating article');
    $html = app(DraftMarkdown::class)->html("<script>alert(1)</script>\n\n![alt](https://example.invalid/i) [x](https://example.invalid/)");
    $check(!preg_match('/<(script|img|a)\b/i', $html), 'no raw script, images or active links');
    [$id, $repeat] = $flow->save($actor, null, $input);
    $first = $flow->own($actor, $id);
    $check(!$repeat && $first->draftVersion->version_number == 1 && $first->draftVersion->created_by == $actor->id
        && $first->author_id == $actor->id && !$first->published_version_id, 'owner + draft v1; forged fields ignored');
    $check($flow->save($actor, null, $input) === [$id, true] &&
        DB::table('knowledge_articles')->count() === $before + 1, 'duplicate create');
    $reject(409, fn () => $flow->save($actor, null, ['title' => 'changed'] + $input), 'request key conflict');
    $reject(403, fn () => $controller->show($req($other), $id), 'reader cannot view by ID');
    // Chỉ cấp quyền tạm trong bộ nhớ để kiểm tra điều kiện đúng chủ bài.
    $other->is_super_admin = true;
    $reject(404, fn () => $controller->show($req($other), $id), 'other writer cannot view by ID');
    $edit = ['base_version_id' => $first->draft_version_id, 'change_reason' => 'Test revision',
        'title' => 'KNW v2', 'request_key' => $key()] + $input;
    $reject(404, fn () => $flow->save($other, $id, $edit), 'other writer cannot edit');
    $flow->save($actor, $id, $edit);
    $check($flow->save($actor, $id, $edit) === [$id, true], 'duplicate edit');
    $reject(409, fn () => $flow->save($actor, $id, ['request_key' => $key()] + $edit), 'stale tab');
    $latest = $flow->own($actor, $id);
    $check($latest->draftVersion->version_number == 2 && $first->draftVersion->fresh()->title === 'Bài thử'
        && DB::table('knowledge_article_versions')->where('article_id', $id)->count() === 2, 'v2 keeps v1 intact');
    $check(str_contains($controller->show($req($actor), $id)->getContent(), 'KNW v2'), 'render latest draft');
    $check(str_contains($controller->form($req($actor), $id)->getContent(), 'KNW v2'), 'render edit');
    $check(DB::table('knowledge_draft_events')->where('article_id', $id)->count() === 2, 'two audit events');
    $stale = ['action' => 'save', 'request_key' => $key(), 'title' => 'Tab B',
        'content' => 'Bản chưa lưu </textarea><script>bad()</script>', 'change_reason' => 'Ghi chú B'] + $edit;
    $res = $controller->submit($req($actor, $stale), $id);
    $body = $res->getContent();
    $check($res->getStatusCode() === 409 && $res->headers->hasCacheControlDirective('no-store')
        && str_contains($body, 'Bài viết đã có phiên bản mới'), 'friendly 409 with no-store');
    $check(str_contains($body, 'Phiên bản 1') && str_contains($body, 'Phiên bản 2')
        && str_contains($body, route('knowledge.drafts.show', ['id' => $id])), 'v1 and v2, link to owned draft');
    $check(str_contains($body, 'Tab B') && str_contains($body, 'Ghi chú B')
        && str_contains($body, e($stale['content'])) && !str_contains($body, '<script>bad()'),
        'unsaved fields escaped');
    $sameKey = $controller->submit($req($actor, ['request_key' => $edit['request_key']] + $stale), $id);
    $check($sameKey->getStatusCode() === 409 && str_contains($sameKey->getContent(), 'Bài viết đã có phiên bản mới'),
        'duplicated browser tab with shared request key');
    $duplicateForm = $controller->submit($req($actor, ['action' => 'save', 'title' => 'Other value'] + $input));
    $check($duplicateForm->getStatusCode() === 409 && str_contains($duplicateForm->getContent(), 'Biểu mẫu này đã được dùng'),
        'reused create form');
    $reject(404, fn () => $controller->submit($req($other, $stale), $id), '409 page cannot bypass ownership');
    $jsonRequest = $req($actor, $stale);
    $jsonRequest->headers->set('Accept', 'application/json');
    $reject(409, fn () => $controller->submit($jsonRequest, $id), 'JSON still uses normal error handling');
    $check($flow->own($actor, $id)->draftVersion->title === 'KNW v2'
        && DB::table('knowledge_article_versions')->where('article_id', $id)->count() === 2
        && DB::table('knowledge_draft_events')->where('article_id', $id)->count() === 2,
        'conflicts do not overwrite or add events');
    $next = ['base_version_id' => $latest->draft_version_id, 'request_key' => $key()] + $edit;
    DB::table('knowledge_approvals')->insert(['article_id' => $id, 'version_id' => $latest->draft_version_id,
        'submitted_by' => $actor->id, 'decision' => 'pending', 'idempotency_key' => $key()]);
    $reject(409, fn () => $flow->save($actor, $id, $next), 'pending approval blocks edit');
    $pendingResponse = $controller->submit($req($actor, ['action' => 'save'] + $next), $id);
    $check($pendingResponse->getStatusCode() === 409 &&
        str_contains($pendingResponse->getContent(), 'Bài viết đang chờ duyệt'), 'pending approval message');
    // Bước 12. Dùng tệp tạm trong bộ kiểm thử, không đọc tài liệu thật của người dùng.
    $sample = "Tai lieu Knowledge dung de kiem thu.\n";
    $makeFile = fn ($name, $body) => \Illuminate\Http\UploadedFile::fake()->createWithContent($name, $body);
    $url = 'https://example.org/guide';
    $sourceInput = ['request_key' => $key(), 'source_urls' => $url."\nhttps://example.org/faq",
        'attachments' => [$makeFile('guide.txt', $sample)]] + $input;
    $reject(422, fn () => $flow->save($actor, null, ['source_urls' => 'javascript:void(0)'] + $sourceInput), 'reject unsafe URL');
    $reject(422, fn () => $flow->save($actor, null, ['source_urls' => $url."\n".$url] + $sourceInput), 'reject repeated URL');
    $reject(422, fn () => $flow->save($actor, null, ['attachments' => [$makeFile('bad.pdf', $sample)]] + $sourceInput), 'reject false PDF');
    $reject(422, fn () => $flow->save($actor, null, ['attachments' => [$makeFile('big.txt', str_repeat('A', 524289))]] + $sourceInput), 'reject large file');
    $startFiles = DB::table('knowledge_draft_files')->count();
    $previewRequest = $req($actor, ['action' => 'preview'] + array_diff_key($sourceInput, ['attachments' => true]));
    $previewRequest->files->set('attachments', $sourceInput['attachments']);
    $previewWithFile = $controller->submit($previewRequest);
    $check(str_contains($previewWithFile->getContent(), 'guide.txt')
        && DB::table('knowledge_draft_files')->count() === $startFiles, 'preview does not store files');
    $check(str_contains($controller->show($req($actor), $id)->getContent(), 'Cần bổ sung nguồn'), 'missing source warning');
    [$withSources] = $flow->save($actor, null, $sourceInput);
    $check($flow->save($actor, null, $sourceInput) === [$withSources, true], 'idempotent upload');
    $reject(409, fn () => $flow->save($actor, null, ['source_urls' => $url] + $sourceInput), 'same key different sources');
    $item = $flow->own($actor, $withSources);
    $refs = \Modules\Knowledge\Services\DraftSources::current($item);
    $check(count($refs['links']) === 2 && count($refs['files']) === 1, '2 links + 1 file');
    $source = $refs['files'][0]['id'];
    $response = $controller->download($req($actor), $withSources, $source);
    $check($response->getContent() === $sample && $response->headers->hasCacheControlDirective('no-store')
        && str_starts_with($response->headers->get('Content-Disposition'), 'attachment'), 'private download');
    $reject(404, fn () => $controller->download($req($other), $withSources, $source), 'different user denied');
    $reject(404, fn () => $controller->download($req($actor), $id, $source), 'different article denied');
    $check(str_contains($controller->show($req($actor), $withSources)->getContent(),
        route('knowledge.drafts.source', ['id' => $withSources, 'source' => $source])), 'protected URL rendered');
    // Giữ tệp của bản 1 khi tạo bản 2. Không lưu thêm bản sao nhị phân.
    $change = ['request_key' => $key(), 'base_version_id' => $item->draft_version_id,
        'change_reason' => 'Giu tep', 'source_urls' => $url] + $input;
    $flow->save($actor, $withSources, $change);
    $second = $flow->own($actor, $withSources);
    $secondRefs = \Modules\Knowledge\Services\DraftSources::current($second);
    $check(count($secondRefs['files']) === 1 && count($secondRefs['links']) === 1
        && DB::table('knowledge_draft_files')->count() === $startFiles + 1
        && $second->draftVersion->snapshot_hash !== $item->draftVersion->snapshot_hash, 'reuse file, versioned links and hash');
    $reject(404, fn () => $controller->download($req($actor), $withSources, $source), 'old URL denied');
    $drop = ['request_key' => $key(), 'base_version_id' => $second->draft_version_id,
        'source_urls' => '', 'remove_sources' => [$secondRefs['files'][0]['id']]] + $change;
    $reject(422, fn () => $flow->save($actor, $withSources, ['remove_sources' => [$source]] + $drop), 'cannot remove unrelated source');
    $flow->save($actor, $withSources, $drop);
    $check(\Modules\Knowledge\Services\DraftSources::current($flow->own($actor, $withSources))
        === ['links' => [], 'files' => []] && DB::table('knowledge_version_sources')
        ->where('version_id', $item->draft_version_id)->count() === 3, 'removal preserves history');
    DB::table('knowledge_categories')->where('id', $category)->update(['is_active' => false]);
    $reject(422, fn () => $flow->save($actor, null, ['request_key' => $key()] + $input), 'inactive category');
} finally {
    DB::rollBack();
}
$check(!DB::table('knowledge_articles')->where('id', $id)->exists()
    && !DB::table('knowledge_categories')->where('id', $category)->exists()
    && !DB::table('users')->where('id', $other->id)->exists(), 'rollback');
$check(!DB::table('knowledge_draft_files')->where('article_id', $withSources)->exists()
    && !DB::table('knowledge_version_sources')->where('article_id', $withSources)->exists(), 'source rollback');
echo "SOURCES SMOKE OK".PHP_EOL;
echo "DRAFT SMOKE OK\n";
