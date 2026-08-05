<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turns the consultation inbox into a worked pipeline.
     *
     * A lead with nobody's name against it and no date to chase it on is one
     * everybody assumes somebody else is handling, which is how a consultation
     * request goes quiet without anyone deciding that it should.
     */
    public function up(): void
    {
        Schema::table('contact_requests', function (Blueprint $table) {
            // Null while the lead is unclaimed, which is a state the queue has
            // to be able to show rather than hide behind a default owner.
            $table->foreignIdFor(User::class, 'assigned_to')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
            // A date, not a timestamp: "chase them on Thursday" is how the work
            // is actually planned, and a time of day would be invented.
            $table->date('follow_up_at')->nullable()->after('assigned_to');

            // Chasing the queue means asking "what is due" on every visit, so
            // the date is indexed. Status already is, from the original table.
            $table->index('follow_up_at');
        });
    }

    public function down(): void
    {
        Schema::table('contact_requests', function (Blueprint $table) {
            $table->dropIndex(['follow_up_at']);
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn('follow_up_at');
        });
    }
};
