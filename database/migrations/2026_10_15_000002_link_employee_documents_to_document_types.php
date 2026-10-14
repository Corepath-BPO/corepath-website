<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The retired DocumentCategory enum's values and the seeded type each one
     * becomes.
     *
     * @var array<string, string>
     */
    private const CATEGORIES = [
        'diploma' => 'Diploma',
        'certificate' => 'Certificate',
        'photo' => 'Photo',
        'eligibility' => 'Eligibility',
        'other' => 'Other',
    ];

    public function up(): void
    {
        Schema::table('employee_documents', function (Blueprint $table) {
            $table->foreignId('document_type_id')->nullable()->after('employee_id')
                ->constrained()->restrictOnDelete();
        });

        foreach (self::CATEGORIES as $category => $name) {
            DB::table('employee_documents')
                ->where('category', $category)
                ->update(['document_type_id' => $this->typeId($name)]);
        }

        // A value the enum never had (a hand-edited row) lands on Other.
        DB::table('employee_documents')
            ->whereNull('document_type_id')
            ->update(['document_type_id' => $this->typeId('Other')]);

        // Expand only: `category` stays and `document_type_id` stays nullable,
        // because the deploy migrates while the old containers are still
        // serving and they insert `category` without a type. A later migration
        // fills any such row from its category, makes the column NOT NULL and
        // drops `category` (see docs/docker.md, expand/contract).
    }

    public function down(): void
    {
        foreach (self::CATEGORIES as $category => $name) {
            DB::table('employee_documents')
                ->where('document_type_id', $this->typeId($name))
                ->update(['category' => $category]);
        }

        Schema::table('employee_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('document_type_id');
        });
    }

    private function typeId(string $name): int
    {
        return (int) DB::table('document_types')->where('name', $name)->value('id');
    }
};
