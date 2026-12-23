
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_articles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('author_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('knowledge_articles')
                ->restrictOnDelete();

            $table->unsignedBigInteger('category_id')
                ->nullable();

            $table->unsignedBigInteger('draft_version_id')
                ->nullable();

            $table->unsignedBigInteger('published_version_id')
                ->nullable();

            $table->string('status', 30)
                ->default('draft');

            $table->timestamps();

            $table->index(['author_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_articles');
    }
};
