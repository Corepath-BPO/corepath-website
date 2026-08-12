<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The company handbook: one row per policy staff are expected to follow.
 *
 * Kept apart from announcements, which are dated news. A policy is standing
 * reference material -- it is browsed when someone needs an answer, not read
 * once and scrolled past.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_policies', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->default('general');
            // One or two lines shown in the list, so staff can find the right
            // policy without opening every one of them.
            $table->string('summary', 500)->nullable();
            $table->longText('body');
            // When the policy took effect, which is not when it was typed up.
            $table->date('effective_date')->nullable();
            $table->boolean('is_published')->default(false);
            // Hand-arranged position within a category. Handbooks have an
            // order that matters -- conduct before dress code -- and neither
            // alphabetical nor chronological gives it.
            $table->unsignedInteger('sort_order')->default(0);
            // Nulled rather than cascaded if the account is removed: losing the
            // policy because the admin who wrote it left would be worse than
            // losing the attribution.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // The staff list reads exactly this: published, in handbook order.
            $table->index(['is_published', 'category', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_policies');
    }
};
