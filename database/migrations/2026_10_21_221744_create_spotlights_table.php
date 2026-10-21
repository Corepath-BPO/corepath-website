<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employee Spotlight: a finished graphic about a colleague, shown on the
 * public site under About. Unlike an award, nothing on the page is built
 * from fields -- the graphic carries the content.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spotlights', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            // For HR's reference only; the page shows the graphic, not the record.
            $table->foreignIdFor(Employee::class)->nullable()->constrained()->nullOnDelete();
            $table->string('image_path');
            $table->string('thumb_path');
            $table->unsignedInteger('thumb_width');
            $table->unsignedInteger('thumb_height');
            $table->date('featured_on');
            $table->boolean('is_published')->default(false);
            $table->foreignIdFor(User::class, 'created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'featured_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spotlights');
    }
};
