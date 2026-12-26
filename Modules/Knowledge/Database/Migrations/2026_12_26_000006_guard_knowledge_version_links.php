<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// KNW-MF-02 / KNW-MF-04. Chạy sau 000004 và 000005, khi không có tiến trình ghi.
return new class extends Migration
{
    public function up(): void
    {
        if (!DB::connection()->pretending()) {
            $this->checkExistingData();
        }

        // Giữ nguyên tên và kiểu cột của PR #5. Không tự sinh mã cho dữ liệu cũ.
        Schema::table('knowledge_approvals', function (Blueprint $table) {
            $table->dropIndex(['idempotency_key']);
        });
        Schema::table('knowledge_approvals', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->nullable(false)->change();
        });
        Schema::table('knowledge_approvals', function (Blueprint $table) {
            $table->unique(['idempotency_key', 'submitted_by'], 'knw_request_user_uq');
        });

        // Cặp này là đích chung của cả bốn khóa ngoại bên dưới.
        Schema::table('knowledge_article_versions', function (Blueprint $table) {
            $table->unique(['article_id', 'id'], 'knw_version_owner_uq');
        });
        Schema::table('knowledge_article_versions', function (Blueprint $table) {
            $table->index(['article_id', 'restored_from_version_id'], 'knw_restore_ix');
            $table->foreign(['article_id', 'restored_from_version_id'], 'knw_restore_fk')
                ->references(['article_id', 'id'])->on('knowledge_article_versions');
        });
        Schema::table('knowledge_approvals', function (Blueprint $table) {
            $table->index(['article_id', 'version_id'], 'knw_approval_ix');
            $table->foreign(['article_id', 'version_id'], 'knw_approval_fk')
                ->references(['article_id', 'id'])->on('knowledge_article_versions');
        });
        Schema::table('knowledge_articles', function (Blueprint $table) {
            foreach (['draft', 'published'] as $kind) {
                $columns = ['id', $kind.'_version_id'];
                $table->index($columns, 'knw_'.$kind.'_ix');
                $table->foreign($columns, 'knw_'.$kind.'_fk')
                    ->references(['article_id', 'id'])->on('knowledge_article_versions');
            }
        });
    }

    private function checkExistingData(): void
    {
        $requests = DB::table('knowledge_approvals');
        if ((clone $requests)->whereNull('idempotency_key')->orWhere('idempotency_key', '')->exists()) {
            throw new RuntimeException('KNW: Có yêu cầu thiếu mã. Đối soát trước khi nâng cấp.');
        }
        if ((clone $requests)->select('idempotency_key', 'submitted_by')
            ->groupBy('idempotency_key', 'submitted_by')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('KNW: Trùng mã yêu cầu của cùng người gửi. Dừng nâng cấp.');
        }

        foreach ([
            ['knowledge_approvals', 'article_id', 'version_id'],
            ['knowledge_article_versions', 'article_id', 'restored_from_version_id'],
            ['knowledge_articles', 'id', 'draft_version_id'],
            ['knowledge_articles', 'id', 'published_version_id'],
        ] as [$table, $owner, $link]) {
            $invalid = DB::table($table.' as src')
                ->whereNotNull('src.'.$link)
                ->whereNotExists(function (Builder $query) use ($owner, $link) {
                    $query->select('v.id')->from('knowledge_article_versions as v')
                        ->whereColumn('v.article_id', 'src.'.$owner)
                        ->whereColumn('v.id', 'src.'.$link);
                })->exists();
            if ($invalid) {
                throw new RuntimeException("KNW: Kiểm tra {$table}.{$link} trước khi nâng cấp.");
            }
        }
    }

    public function down(): void
    {
        // Gỡ liên kết ngược trước khi gỡ khóa duy nhất của bảng phiên bản.
        Schema::table('knowledge_articles', function (Blueprint $table) {
            foreach (['draft', 'published'] as $kind) {
                $table->dropForeign('knw_'.$kind.'_fk');
                $table->dropIndex('knw_'.$kind.'_ix');
            }
        });
        Schema::table('knowledge_approvals', function (Blueprint $table) {
            $table->dropForeign('knw_approval_fk');
            $table->dropIndex('knw_approval_ix');
            $table->dropUnique('knw_request_user_uq');
        });
        Schema::table('knowledge_article_versions', function (Blueprint $table) {
            $table->dropForeign('knw_restore_fk');
            $table->dropIndex('knw_restore_ix');
            $table->dropUnique('knw_version_owner_uq');
        });
        Schema::table('knowledge_approvals', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->nullable()->change();
        });
        Schema::table('knowledge_approvals', function (Blueprint $table) {
            $table->index('idempotency_key');
        });
    }
};
