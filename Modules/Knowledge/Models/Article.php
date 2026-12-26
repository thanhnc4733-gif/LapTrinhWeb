<?php

namespace Modules\Knowledge\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Article extends Model
{
    protected $table = 'knowledge_articles';

    protected $guarded = ['*'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Article::class, 'parent_id');
    }
        // Quan hệ với danh mục bài tri thức
    public function category(): BelongsTo
    {
        return $this->belongsTo(
            Category::class,
            'category_id'
        );
    }

    // Quan hệ nhiều - nhiều với thẻ từ khóa
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            Tag::class,
            'knowledge_article_tags',
            'article_id',
            'tag_id'
        )->withTimestamps();
    }
    // Danh sách các phiên bản của bài tri thức
    public function versions(): HasMany
    {
        return $this->hasMany(ArticleVersion::class, 'article_id');
    }

    // Phiên bản nháp hiện tại
    public function draftVersion(): BelongsTo
    {
        return $this->belongsTo(ArticleVersion::class, 'draft_version_id');
    }

    // Phiên bản đang công bố
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(ArticleVersion::class, 'published_version_id');
    }

    // Lịch sử các yêu cầu phê duyệt
    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'article_id');
    }
}
