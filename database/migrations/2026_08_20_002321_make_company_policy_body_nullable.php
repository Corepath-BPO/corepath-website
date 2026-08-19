<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A policy may now be a document rather than a written page.
 *
 * Companies arrive with a handbook already written in Word or signed as a PDF.
 * Retyping it into the editor is the slowest possible way to get a handbook
 * online, so the file itself is allowed to be the policy and the body is left
 * empty. One of the two is still required -- that rule lives in the requests,
 * because "has an attachment" is not something a column can check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_policies', function (Blueprint $table) {
            $table->longText('body')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('company_policies', function (Blueprint $table) {
            $table->longText('body')->nullable(false)->change();
        });
    }
};
