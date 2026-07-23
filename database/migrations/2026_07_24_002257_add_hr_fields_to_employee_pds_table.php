<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employee_pds', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('place_of_birth');
            $table->string('sex')->nullable()->after('date_of_birth');
            $table->string('civil_status')->nullable()->after('sex');
            $table->string('sss_number')->nullable()->after('gsis_number');
            $table->string('philhealth_number')->nullable()->after('sss_number');
            $table->string('pagibig_number')->nullable()->after('philhealth_number');
            $table->string('tin')->nullable()->after('pagibig_number');
            $table->string('emergency_contact_name')->nullable()->after('personal_email');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->string('emergency_contact_relationship')->nullable()->after('emergency_contact_phone');
        });

        // Backfill existing PDS records from the employee record (single source going forward).
        DB::table('employee_pds')->orderBy('id')->each(function (object $pds): void {
            $employee = DB::table('employees')->where('id', $pds->employee_id)->first();

            if ($employee === null) {
                return;
            }

            DB::table('employee_pds')->where('id', $pds->id)->update([
                'date_of_birth' => $employee->birthdate,
                'sex' => $employee->gender,
                'civil_status' => $employee->civil_status,
                'sss_number' => $employee->sss_number,
                'philhealth_number' => $employee->philhealth_number,
                'pagibig_number' => $employee->pagibig_number,
                'tin' => $employee->tin,
                'emergency_contact_name' => $employee->emergency_contact_name,
                'emergency_contact_phone' => $employee->emergency_contact_phone,
                'emergency_contact_relationship' => $employee->emergency_contact_relationship,
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_pds', function (Blueprint $table) {
            $table->dropColumn([
                'date_of_birth', 'sex', 'civil_status',
                'sss_number', 'philhealth_number', 'pagibig_number', 'tin',
                'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship',
            ]);
        });
    }
};
