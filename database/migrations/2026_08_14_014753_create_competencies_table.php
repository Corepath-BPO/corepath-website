<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The behaviours everyone is appraised on, company-wide.
 *
 * Company-wide rather than per position, which is the opposite of how KPIs are
 * held -- and deliberately so. KPIs are targets, and a support agent's targets
 * mean nothing to an accountant. Competencies are how somebody works, and the
 * point of a shared list is that two people in different roles can be compared
 * on it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competencies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            // A share of the competency half of the appraisal. Decimal rather
            // than float for the same reason as everywhere else here: a
            // weighting that rounds is a score that argues.
            $table->decimal('weight', 5, 2);
            // Who defined it, kept for the audit trail. Nulled rather than
            // cascaded if that account is later removed.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competencies');
    }
};
