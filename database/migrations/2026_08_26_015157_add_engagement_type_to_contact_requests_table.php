<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the enquiry is for a full-time or part-time position.
 *
 * Asked on the pricing estimate form, because the answer changes the quote:
 * the standard commitment is 40 hours a week, and part time is assessed per
 * role rather than offered as a rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_requests', function (Blueprint $table) {
            $table->string('engagement_type')->nullable()->after('headcount_wanted');
        });
    }

    public function down(): void
    {
        Schema::table('contact_requests', function (Blueprint $table) {
            $table->dropColumn('engagement_type');
        });
    }
};
