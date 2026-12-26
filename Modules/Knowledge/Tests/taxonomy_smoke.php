<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Models\Category;
use Modules\Knowledge\Models\Tag;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$app = require dirname(__DIR__, 3) . '/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// Chỉ cho phép chạy trong môi trường phát triển hoặc kiểm thử
if (!$app->environment(['local', 'testing'])) {
    fwrite(STDERR, "Chi duoc chay tren local hoac testing.\n");
    exit(1);
}

$passed = 0;
$exitCode = 0;

function checkTaxonomy(bool $condition, string $message): void
{
    global $passed;

    if (!$condition) {
        throw new RuntimeException($message);
    }

    $passed++;

    echo "[PASS] {$message}\n";
}

echo "=== KNOWLEDGE TAXONOMY SMOKE TEST ===\n";

DB::beginTransaction();

try {
    $code = Str::lower(Str::random(12));

    // Lấy ID người dùng hiện có
    $userId = DB::table('users')->value('id');

    if (!$userId) {
        throw new RuntimeException('Khong tim thay nguoi dung.');
    }

    // TEST 01: Tạo danh mục cha
    $parent = new Category();
    $parent->name = 'Cong nghe thong tin ' . $code;
    $parent->slug = 'cntt-' . $code;
    $parent->is_active = true;
    $parent->save();

    checkTaxonomy(
        Category::whereKey($parent->id)->exists(),
        '01 - Tao danh muc cha'
    );

    // TEST 02: Tạo danh mục con
    $child = new Category();
    $child->parent_id = $parent->id;
    $child->name = 'Lap trinh Web ' . $code;
    $child->slug = 'web-' . $code;
    $child->is_active = true;
    $child->save();

    checkTaxonomy(
        Category::whereKey($child->id)->exists(),
        '02 - Tao danh muc con'
    );

    // TEST 03: Kiểm tra danh mục cha
    checkTaxonomy(
        $child->parent()->first()?->is($parent) === true,
        '03 - Quan he danh muc con den cha'
    );

    // TEST 04: Kiểm tra danh mục con
    checkTaxonomy(
        $parent->children()->whereKey($child->id)->exists(),
        '04 - Quan he danh muc cha den con'
    );

    // TEST 05: Lọc danh mục đang hoạt động
    $child->is_active = false;
    $child->save();

    checkTaxonomy(
        Category::active()->whereKey($parent->id)->exists()
        && !Category::active()->whereKey($child->id)->exists(),
        '05 - Loc danh muc dang hoat dong'
    );

    $child->is_active = true;
    $child->save();

    // TEST 06: Lọc danh mục gốc
    checkTaxonomy(
        Category::root()->whereKey($parent->id)->exists()
        && !Category::root()->whereKey($child->id)->exists(),
        '06 - Loc danh muc goc'
    );

    // TEST 07: Tạo thẻ từ khóa
    $tag1 = new Tag();
    $tag1->name = 'Laravel ' . $code;
    $tag1->slug = 'laravel-' . $code;
    $tag1->is_active = true;
    $tag1->save();

    $tag2 = new Tag();
    $tag2->name = 'PHP ' . $code;
    $tag2->slug = 'php-' . $code;
    $tag2->is_active = false;
    $tag2->save();

    checkTaxonomy(
        Tag::whereIn('id', [$tag1->id, $tag2->id])->count() === 2,
        '07 - Tao the tu khoa'
    );

    // TEST 08: Lọc thẻ đang hoạt động
    checkTaxonomy(
        Tag::active()->whereKey($tag1->id)->exists()
        && !Tag::active()->whereKey($tag2->id)->exists(),
        '08 - Loc the dang hoat dong'
    );

    $tag2->is_active = true;
    $tag2->save();

    // Tạo bài viết thử nghiệm
    $article = new Article();
    $article->author_id = $userId;
    $article->category_id = $child->id;
    $article->status = 'draft';
    $article->save();

    // TEST 09: Bài viết thuộc danh mục
    checkTaxonomy(
        $article->category()->first()?->is($child) === true,
        '09 - Bai viet thuoc danh muc'
    );

    // TEST 10: Danh mục chứa bài viết
    checkTaxonomy(
        $child->articles()->whereKey($article->id)->exists(),
        '10 - Danh muc chua bai viet'
    );

    // TEST 11: Quan hệ nhiều - nhiều
    $article->tags()->attach([
        $tag1->id,
        $tag2->id
    ]);

    checkTaxonomy(
        $article->tags()->count() === 2
        && $tag1->articles()->whereKey($article->id)->exists()
        && $tag2->articles()->whereKey($article->id)->exists(),
        '11 - Quan he nhieu nhieu Article va Tag'
    );

    // TEST 12: Gỡ thẻ khỏi bài viết
    $article->tags()->detach($tag1->id);

    checkTaxonomy(
        $article->tags()->count() === 1
        && $article->tags()->whereKey($tag2->id)->exists()
        && Tag::whereKey($tag1->id)->exists(),
        '12 - Go the khoi bai viet'
    );

    echo "\n=== RESULT: {$passed}/12 TESTS PASSED ===\n";

} catch (Throwable $e) {
    $exitCode = 1;

    fwrite(STDERR, "\n[FAIL] " . $e->getMessage() . "\n");

    echo "Passed: {$passed}/12\n";

} finally {
    // Hoàn tác các bản ghi kiểm thử
    DB::rollBack();

    echo "Database rollback completed.\n";
}

exit($exitCode);