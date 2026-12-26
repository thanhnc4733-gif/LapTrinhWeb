<?php

namespace Modules\Knowledge\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    // Tên bảng trong database
    protected $table = 'knowledge_tags';

    // Ngăn gán dữ liệu hàng loạt ngoài ý muốn
    protected $guarded = ['*'];

    // Chuyển đổi kiểu dữ liệu
    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Quan hệ nhiều - nhiều với bài tri thức
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(
            Article::class,
            'knowledge_article_tags',
            'tag_id',
            'article_id'
        )->withTimestamps();
    }

    // Lọc các thẻ đang hoạt động
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}