<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_article_tags', function (Blueprint $table) {

            // Khóa ngoại liên kết bài tri thức
            $table->foreignId('article_id')
                ->constrained('knowledge_articles')
                ->cascadeOnDelete();

            // Khóa ngoại liên kết thẻ từ khóa
            $table->foreignId('tag_id')
                ->constrained('knowledge_tags')
                ->cascadeOnDelete();

            // Khóa chính kép, ngăn liên kết trùng
            $table->primary(['article_id', 'tag_id']);

            // Hỗ trợ tìm bài viết theo thẻ
            $table->index('tag_id');

            // Thời gian tạo và cập nhật
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_article_tags');
    }
};