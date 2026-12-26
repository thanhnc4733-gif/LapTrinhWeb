<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_article_versions', function (Blueprint $table) {
            $table->id();

            // Bài tri thức gốc
            $table->foreignId('article_id')
                ->constrained('knowledge_articles')
                ->restrictOnDelete();

            // Số thứ tự phiên bản (tăng dần theo từng bài, không trùng)
            $table->unsignedInteger('version_number');

            // Nội dung snapshot của phiên bản
            $table->string('title');
            $table->longText('content');
            $table->string('snapshot_hash', 64)->nullable();

            // Lý do chỉnh sửa hoặc khôi phục
            $table->text('change_reason')->nullable();

            // Lưu vết phiên bản gốc nếu được tạo từ thao tác khôi phục (restore)
            $table->unsignedBigInteger('restored_from_version_id')->nullable();

            // Trạng thái phiên bản: draft, pending_review, approved, rejected, published, superseded
            $table->string('status', 30)->default('draft');

            // Người tạo hoặc chỉnh sửa phiên bản
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Thời điểm công bố phiên bản
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            // Cấm trùng số phiên bản trong cùng một bài viết
            $table->unique(['article_id', 'version_number'], 'knw_article_version_unique');
            $table->index(['article_id', 'status']);
            $table->index('restored_from_version_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_article_versions');
    }
};