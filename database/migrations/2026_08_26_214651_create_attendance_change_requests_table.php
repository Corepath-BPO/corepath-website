<?php

use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Requests from staff to have a shift's punches corrected.
     *
     * Attendance is read-only for the person it belongs to -- a timesheet
     * nobody but its subject can edit is not a record of anything. A forgotten
     * punch-out or a mistimed break is therefore raised here, with a reason,
     * and an admin decides. Approving writes the requested punches onto the
     * shift, so the table doubles as the audit trail for who changed a
     * timesheet, when, and on whose word.
     */
    public function up(): void
    {
        Schema::create('attendance_change_requests', function (Blueprint $table) {
            $table->id();
            // Whose attendance this concerns. Always the requester today, but
            // stored in its own column so the queue can be read by employee.
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            // Null when the shift was never recorded at all -- a missed
            // punch-in leaves no row to point at. Approving one of those
            // creates the shift. nullOnDelete rather than cascade: if HR
            // resets the entry, the request is still the record of the ask.
            $table->foreignIdFor(TimeEntry::class)->nullable()->constrained()->nullOnDelete();
            // Kept alongside the entry, not derived from it: the day is what
            // the request is about, and it must survive the entry going away.
            $table->date('work_date');
            // The punches as the employee says they should read. Nullable
            // throughout -- a request may correct only the punch-out, and a
            // null means "leave this one alone" is not expressible, so the
            // form always submits the whole shift as it should stand.
            $table->timestamp('requested_clock_in_at')->nullable();
            $table->timestamp('requested_meal_break_start_at')->nullable();
            $table->timestamp('requested_meal_break_end_at')->nullable();
            $table->timestamp('requested_clock_out_at')->nullable();
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->foreignIdFor(User::class, 'reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            // The employee's own history, and the admin queue, are the only
            // two ways this table is ever read.
            $table->index(['user_id', 'status']);
            $table->index(['status', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_change_requests');
    }
};
