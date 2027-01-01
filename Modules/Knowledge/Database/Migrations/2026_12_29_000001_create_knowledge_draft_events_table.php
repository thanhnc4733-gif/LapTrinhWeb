<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('knowledge_draft_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->uuid('request_key');
            $table->unique(['actor_id', 'request_key'], 'knw_draft_request_uq');
            $table->char('payload_hash', 64);
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('version_id');
            $table->foreign(['article_id', 'version_id'], 'knw_draft_event_version_fk')
                ->references(['article_id', 'id'])->on('knowledge_article_versions')->restrictOnDelete();
            $table->unsignedBigInteger('base_version_id')->nullable();
            $table->unsignedBigInteger('category_id');
            $table->string('event_type', 30);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_draft_events');
    }
};
