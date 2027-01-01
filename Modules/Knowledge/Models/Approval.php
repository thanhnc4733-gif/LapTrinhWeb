<?php

namespace Modules\Knowledge\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    protected $table = 'knowledge_approvals';

    protected $guarded = ['*'];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    // Bài tri thức liên quan
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    // Phiên bản (snapshot) được duyệt
    public function version(): BelongsTo
    {
        return $this->belongsTo(ArticleVersion::class, 'version_id');
    }

    // Tác giả gửi duyệt
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    // Người thực hiện duyệt
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}