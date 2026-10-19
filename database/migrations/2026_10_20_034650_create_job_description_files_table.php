<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A job description can carry several documents -- the signed copy, SOPs --
 * for an employee or for the position template behind them.
 *
 * Expand only: each owner's single uploaded file is copied in, and the old
 * job_description_path/name/uploaded_at columns stay until a later contract
 * migration, so containers still serving during the deploy keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_description_files', function (Blueprint $table) {
            $table->id();
            $table->morphs('owner');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        foreach (['employees' => 'App\Models\Employee', 'positions' => 'App\Models\Position'] as $table => $ownerType) {
            DB::table($table)
                ->whereNotNull('job_description_path')
                ->orderBy('id')
                ->each(function (object $owner) use ($ownerType): void {
                    $uploadedAt = $owner->job_description_uploaded_at ?? now();

                    DB::table('job_description_files')->insert([
                        'owner_type' => $ownerType,
                        'owner_id' => $owner->id,
                        'file_path' => $owner->job_description_path,
                        'original_name' => $owner->job_description_name ?? basename($owner->job_description_path),
                        'mime_type' => match (strtolower(pathinfo($owner->job_description_path, PATHINFO_EXTENSION))) {
                            'pdf' => 'application/pdf',
                            'doc' => 'application/msword',
                            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            default => null,
                        },
                        'created_at' => $uploadedAt,
                        'updated_at' => $uploadedAt,
                    ]);
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('job_description_files');
    }
};
