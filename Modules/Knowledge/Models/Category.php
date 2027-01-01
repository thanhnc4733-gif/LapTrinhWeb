<?php

namespace Modules\Knowledge\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    // Tên bảng trong database
    protected $table = 'knowledge_categories';

    // Ngăn gán dữ liệu hàng loạt ngoài ý muốn
    protected $guarded = ['*'];

    // Chuyển đổi kiểu dữ liệu
    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Lấy danh mục cha
    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            Category::class,
            'parent_id'
        );
    }

    // Lấy danh sách danh mục con
    public function children(): HasMany
    {
        return $this->hasMany(
            Category::class,
            'parent_id'
        );
    }

    // Lấy danh sách bài viết thuộc danh mục
    public function articles(): HasMany
    {
        return $this->hasMany(
            Article::class,
            'category_id'
        );
    }

    // Lọc danh mục đang hoạt động
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // Lọc danh mục gốc
    public function scopeRoot(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }
}