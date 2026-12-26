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
            ->where('status', 'draft')
            ->with([
                'author:id,name',
                'draftVersion'
            ])
            ->latest('id')
            ->paginate(15);

        return view('knowledge::articles.index', [
            'articles' => $articles,
        ]);
    }
}