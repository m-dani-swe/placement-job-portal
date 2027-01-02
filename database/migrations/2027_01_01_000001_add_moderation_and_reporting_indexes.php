<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opportunities', function (Blueprint $table) {
            // Existing rows stay visible; new employer posts are set to pending in code.
            $table->string('moderation_status', 20)->default('approved')->after('status');
            $table->string('moderation_note')->nullable()->after('moderation_status');
            $table->index(['status', 'moderation_status', 'published_at'], 'opportunities_listing_index');
        });
        Schema::table('applications', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'applications_stage_index');
        });
        Schema::table('application_status_histories', function (Blueprint $table) {
            $table->index(['from_status', 'application_id', 'to_status', 'created_at'], 'histories_first_review_index');
        });
    }

    public function down(): void
    {
        Schema::table('application_status_histories', fn (Blueprint $table) => $table->dropIndex('histories_first_review_index'));
        Schema::table('applications', fn (Blueprint $table) => $table->dropIndex('applications_stage_index'));
        Schema::table('opportunities', function (Blueprint $table) {
            $table->dropIndex('opportunities_listing_index');
            $table->dropColumn(['moderation_status', 'moderation_note']);
        });
    }
};
