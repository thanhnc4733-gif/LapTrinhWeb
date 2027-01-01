<?php

namespace Modules\Knowledge\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Knowledge\Models\Article;

class ArticleController
{
    public function index(Request $request)
    {
        $articles = Article::query()
            ->where('author_id', $request->user()->id)
            ->whereIn('status', ['draft', 'pending_review', 'approved', 'rejected', 'published'])
            ->with([
                'author:id,name',
                'draftVersion', 'publishedVersion'
            ])
            ->latest('id')
            ->paginate(15);

        return view('knowledge::articles.index', [
            'articles' => $articles,
        ]);
    }
}
