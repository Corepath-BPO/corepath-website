<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            // How the client wants to meet: a Teams video call, or a phone
            // call the host places to the number on the lead.
            $table->string('meeting_method')->default('teams')->after('client_timezone');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('meeting_method');
        });
    }
};
