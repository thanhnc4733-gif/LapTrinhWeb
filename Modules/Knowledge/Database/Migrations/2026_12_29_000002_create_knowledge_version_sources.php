<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Lưu một bản nội dung riêng tư, nhiều phiên bản cùng bài có thể dùng lại.
        Schema::create('knowledge_draft_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('knowledge_articles')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('filename', 150);
            $table->unsignedInteger('bytes');
            $table->char('sha256', 64);
            $table->longText('body_b64');
            $table->timestamp('created_at');
            $table->unique(['article_id', 'id'], 'knw_private_owner_uq');
        });

        // Hai khóa ghép ngăn lấy tệp bài A gắn nhầm vào phiên bản của bài B.
        Schema::create('knowledge_version_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('version_id');
            $table->unsignedBigInteger('file_id')->nullable();
            $table->text('url')->nullable();
            $table->timestamp('created_at');
            $table->index('version_id', 'knw_source_version_ix');
            $table->foreign(['article_id', 'version_id'], 'knw_source_version_fk')
                ->references(['article_id', 'id'])->on('knowledge_article_versions')->restrictOnDelete();
            $table->foreign(['article_id', 'file_id'], 'knw_source_file_fk')
                ->references(['article_id', 'id'])->on('knowledge_draft_files')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Sao lưu trước khi gỡ vì các phiên bản có thể đang dùng chung một tệp.
        Schema::dropIfExists('knowledge_version_sources');
        Schema::dropIfExists('knowledge_draft_files');
    }
};
