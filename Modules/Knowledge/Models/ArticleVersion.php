<?php

namespace Modules\Knowledge\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleVersion extends Model
{
    protected $table = 'knowledge_article_versions';

    protected $guarded = ['*'];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    // Bài tri thức gốc
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    // Người tạo phiên bản
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Phiên bản nguồn khi khôi phục (restore)
    public function restoredFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'restored_from_version_id');
    }

    // Các lượt trình duyệt của phiên bản này
    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class, 'version_id');
    }
}