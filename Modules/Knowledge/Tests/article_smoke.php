<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Modules\Knowledge\Models\Article;
use Modules\Knowledge\Http\Controllers\ArticleController;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

if (!app()->environment('local', 'testing')) {
    exit("Chi duoc chay tren moi truong local/testing.\n");
}

$user = User::where('email', 'admin@example.com')
    ->firstOrFail();

DB::beginTransaction();

try {
    $article = new Article();
    $article->author_id = $user->id;
    $article->status = 'draft';
    $article->save();

    $request = Request::create(
        '/modules/knowledge/articles',
        'GET'
    );

    $request->setUserResolver(fn () => $user);

    $view = (new ArticleController())->index($request);

    $articles = $view->getData()['articles'];

    $found = $articles->getCollection()
        ->contains('id', $article->id);

    if (!$found) {
        throw new RuntimeException(
            'FAIL: Khong tim thay bai tri thuc.'
        );
    }

    echo "PASS: Model va Controller lay dung du lieu.\n";

} finally {
    DB::rollBack();
    echo "Da rollback du lieu kiem thu.\n";
}
