<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Let a post name an author who is not a user of this system, or no author
     * at all.
     *
     * Two changes, for two reasons:
     *
     * `user_id` becomes nullable and stops cascading. A byline is credit, not
     * ownership -- an author leaving the company must not delete the articles
     * they wrote. This matches job_postings.created_by, which already gets it
     * right; posts did not.
     *
     * `author_name` carries a guest byline for someone with no account here.
     * Kept separate from the relation rather than replacing it, so a staff
     * author still links to a real user record.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('author_name')->nullable()->after('user_id');
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->dropColumn('author_name');
        });

        // Guest-authored posts have no user to point at, and the restored
        // NOT NULL will not take them. Reassign rather than delete: losing the
        // byline on a rollback is recoverable, losing the article is not.
        $fallbackUserId = DB::table('users')->orderBy('id')->value('id');

        if ($fallbackUserId !== null) {
            DB::table('posts')->whereNull('user_id')->update(['user_id' => $fallbackUserId]);
        }

        Schema::table('posts', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
