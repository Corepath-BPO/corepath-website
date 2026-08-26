<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The byline a public article carries.
     *
     * Named for what they are used for rather than as `title` and `bio`: this
     * is not the employee's position of record -- that lives on the Employee
     * and is HR's to change -- but the credential the writer wants readers to
     * see under an article they wrote.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('author_title')->nullable()->after('photo_path');
            $table->text('author_bio')->nullable()->after('author_title');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['author_title', 'author_bio']);
        });
    }
};
