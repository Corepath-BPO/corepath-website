<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Disciplinary records: what happened, what was decided, and whether the
 * employee has seen it.
 *
 * Read by three parties and nobody else -- the employee it concerns, and HR.
 * That is enforced in App\Policies\DisciplinaryRecordPolicy rather than here,
 * but it is the reason this sits in its own table instead of the 201 file:
 * everything in the 201 is visible to anyone who can open the 201.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disciplinary_records', function (Blueprint $table) {
            $table->id();
            // Goes with the employee. A disciplinary record about nobody is not
            // a record, and keeping it would be keeping personal data about a
            // person whose file has been removed.
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            // When it happened, which is not when it was written up.
            $table->date('incident_date');
            $table->string('offense');
            $table->string('offense_level');
            $table->string('action');
            // Only a suspension is served for a length of time.
            $table->unsignedSmallInteger('suspension_days')->nullable();
            $table->text('description');
            // What the employee is expected to do differently. Separate from
            // the description because one is the finding and the other is the
            // instruction, and staff read the second one hardest.
            $table->text('corrective_action')->nullable();
            // When the decision takes effect -- the first day of a suspension,
            // the date a warning starts running.
            $table->date('effective_on')->nullable();
            // Nulled rather than cascaded: losing the record because the HR
            // officer who wrote it left would be worse than losing the name.
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            // Set when the employee opens and confirms it. Null means they have
            // not, which is a thing HR needs to be able to see.
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            // The employee's own list reads exactly this: their records, newest
            // incident first.
            $table->index(['employee_id', 'incident_date']);
        });

        Schema::create('disciplinary_record_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disciplinary_record_id')->constrained()->cascadeOnDelete();
            // The admin's label for it -- "Notice to Explain", "Signed copy".
            // Falls back to the uploaded filename when empty.
            $table->string('title')->nullable();
            // Private disk. These are scanned notices with signatures on them
            // and must never be servable from public storage.
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disciplinary_record_attachments');
        Schema::dropIfExists('disciplinary_records');
    }
};
