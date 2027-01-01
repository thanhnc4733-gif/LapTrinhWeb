<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_approvals', function (Blueprint $table) {
            $table->id();

            // Bài tri thức được trình duyệt
            $table->foreignId('article_id')
                ->constrained('knowledge_articles')
                ->restrictOnDelete();

            // Đúng phiên bản (snapshot) được gửi duyệt để tránh công bố sai bản
            $table->foreignId('version_id')
                ->constrained('knowledge_article_versions')
                ->restrictOnDelete();

            // Tác giả gửi duyệt
            $table->foreignId('submitted_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Người duyệt (trống khi đang chờ duyệt)
            $table->foreignId('reviewer_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            // Quyết định duyệt: pending, approved, rejected, cancelled
            $table->string('decision', 30)->default('pending');

            // Góp ý hoặc lý do duyệt/trả lại
            $table->text('comment')->nullable();

            // Mã chống gửi trùng yêu cầu (idempotency)
            $table->string('idempotency_key', 100)->nullable();

            // Thời điểm chốt quyết định
            $table->timestamp('decided_at')->nullable();

            $table->timestamps();

            $table->index(['article_id', 'decision']);
            $table->index(['version_id', 'decision']);
            $table->index('idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_approvals');
    }
};