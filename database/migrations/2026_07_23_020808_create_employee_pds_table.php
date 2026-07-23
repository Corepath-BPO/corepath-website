<?php

use App\Models\Employee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_pds', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Employee::class)->unique()->constrained()->cascadeOnDelete();

            // Structured name.
            $table->string('surname')->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('name_extension')->nullable();

            // Personal info extras.
            $table->string('place_of_birth')->nullable();
            $table->decimal('height_m', 4, 2)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('blood_type')->nullable();
            $table->string('gsis_number')->nullable();
            $table->string('agency_employee_number')->nullable();
            $table->string('citizenship')->nullable();
            $table->string('dual_citizenship_type')->nullable();
            $table->string('dual_citizenship_country')->nullable();
            $table->string('telephone')->nullable();
            $table->string('mobile')->nullable();
            $table->string('personal_email')->nullable();

            // Residential address.
            $table->string('res_house_lot')->nullable();
            $table->string('res_street')->nullable();
            $table->string('res_subdivision')->nullable();
            $table->string('res_barangay')->nullable();
            $table->string('res_city')->nullable();
            $table->string('res_province')->nullable();
            $table->string('res_zip')->nullable();

            // Permanent address.
            $table->boolean('perm_same_as_residential')->default(false);
            $table->string('perm_house_lot')->nullable();
            $table->string('perm_street')->nullable();
            $table->string('perm_subdivision')->nullable();
            $table->string('perm_barangay')->nullable();
            $table->string('perm_city')->nullable();
            $table->string('perm_province')->nullable();
            $table->string('perm_zip')->nullable();

            // Family background — spouse.
            $table->string('spouse_surname')->nullable();
            $table->string('spouse_first_name')->nullable();
            $table->string('spouse_middle_name')->nullable();
            $table->string('spouse_name_extension')->nullable();
            $table->string('spouse_occupation')->nullable();
            $table->string('spouse_employer')->nullable();
            $table->string('spouse_business_address')->nullable();
            $table->string('spouse_telephone')->nullable();

            // Family background — parents.
            $table->string('father_surname')->nullable();
            $table->string('father_first_name')->nullable();
            $table->string('father_middle_name')->nullable();
            $table->string('father_name_extension')->nullable();
            $table->string('mother_surname')->nullable();
            $table->string('mother_first_name')->nullable();
            $table->string('mother_middle_name')->nullable();

            // Page-4 declarations (bool + details).
            foreach ([
                'related_to_appointing_authority',
                'guilty_admin_offense',
                'criminally_charged',
                'convicted',
                'separated_from_service',
                'candidate_resigned',
                'immigrant_or_resident_abroad',
                'is_indigenous',
                'is_pwd',
                'is_solo_parent',
            ] as $flag) {
                $table->boolean($flag)->nullable();
                $table->text($flag.'_details')->nullable();
            }

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_pds');
    }
};
