<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records each acceptance of the 201 File declaration.
     *
     * Append-only in practice: a later submission adds a row rather than
     * replacing one, so the history of what was certified and when survives.
     */
    public function up(): void
    {
        Schema::create('employee_declarations', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Employee::class)->constrained()->cascadeOnDelete();
            // Who clicked submit. Normally the employee, but an admin may
            // submit on their behalf, and the record must not blur the two.
            $table->foreignIdFor(User::class, 'accepted_by')->constrained('users')->cascadeOnDelete();
            // Which wording was shown, so the text can be revised later
            // without invalidating what earlier employees actually agreed to.
            $table->string('version');
            // Which consents were ticked, keyed as in Declaration::blocks().
            $table->json('consents');
            // Distinguishes the initial onboarding submission from later
            // re-declarations made when an approved change is applied.
            $table->string('context')->default('onboarding');
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('accepted_at');
            $table->timestamps();

            $table->index(['employee_id', 'accepted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_declarations');
    }
};
