<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_tags', function (Blueprint $table) {
            $table->id();

            // Tên thẻ từ khóa
            $table->string('name', 100)->unique();

            // Định danh thẻ
            $table->string('slug', 150)->unique();

            // Trạng thái hoạt động
            $table->boolean('is_active')->default(true);

            // Thời gian tạo và cập nhật
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_tags');
    }
};