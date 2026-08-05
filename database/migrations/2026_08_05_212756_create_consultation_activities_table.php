<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History of everything that happened to a lead.
     *
     * Status, owner, and follow-up date are all overwritten in place, so
     * without this there is no way to answer "who dropped this lead, when, and
     * what did we know at the time" once the record has moved on.
     */
    public function up(): void
    {
        Schema::create('consultation_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultation_id')->constrained('contact_requests')->cascadeOnDelete();
            // Null when the client's own submission opened the history, rather
            // than a signed-in admin doing something to it.
            $table->foreignIdFor(User::class)->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            // Event-specific detail, e.g. the statuses either side of a change
            // or the date a follow-up was moved to.
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['consultation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultation_activities');
    }
};
