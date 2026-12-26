<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_categories', function (Blueprint $table) {
            $table->id();

            // Danh mục cha
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('knowledge_categories')
                ->restrictOnDelete();

            // Thông tin danh mục
            $table->string('name');

            $table->string('slug')->unique();

            $table->text('description')->nullable();

            // Trạng thái hoạt động
            $table->boolean('is_active')->default(true);

            // Thời gian tạo và cập nhật
            $table->timestamps();

            // Hỗ trợ truy vấn danh mục
            $table->index(['parent_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_categories');
    }
};