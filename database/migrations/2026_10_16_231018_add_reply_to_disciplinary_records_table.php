<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The employee's written explanation in answer to a record.
     *
     * The explanation itself is a set of files, kept beside HR's documents but
     * flagged as the reply, so neither side's papers can be mistaken for the
     * other's. replied_at locks it: once sent, the reply is evidence.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->timestamp('replied_at')->nullable()->after('acknowledged_at');
        });

        Schema::table('disciplinary_record_attachments', function (Blueprint $table) {
            $table->boolean('is_reply')->default(false)->after('disciplinary_record_id');
        });
    }

    public function down(): void
    {
        Schema::table('disciplinary_record_attachments', function (Blueprint $table) {
            $table->dropColumn('is_reply');
        });

        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropColumn('replied_at');
        });
    }
};
