<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What an article points a reader at once they have finished reading.
     *
     * All three are the editor's choice per article rather than derived from
     * the category: two posts filed under "Offshore Staffing" can be relevant
     * to completely different roles, and a link that is merely on-topic
     * converts no better than no link at all.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // Route names from App\Support\ServiceLinks, in the order the
            // editor arranged them. A JSON column rather than a pivot table:
            // the targets are config-defined pages, not rows.
            $table->json('service_links')->nullable()->after('is_featured');
            // A slug from config/case-studies.php. Kept as a plain string for
            // the same reason -- there is no case studies table to point at.
            $table->string('case_study_slug')->nullable()->after('service_links');
            // A key from config/blog.php 'checklists'.
            $table->string('checklist_key')->nullable()->after('case_study_slug');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['service_links', 'case_study_slug', 'checklist_key']);
        });
    }
};
