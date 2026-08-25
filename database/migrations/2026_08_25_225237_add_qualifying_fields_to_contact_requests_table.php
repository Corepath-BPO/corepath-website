<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the consultation form asks a prospective client beyond their name and a
 * paragraph: industry, hiring timeline, team size, and how to reach them.
 *
 * Every column is nullable. Several are required by the form, but leads
 * submitted before this existed have none of them, and a lead already in the
 * pipeline should not become unreadable because the form grew.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_requests', function (Blueprint $table) {
            // The form asks for the two halves; `name` stays as the display
            // name the queue, the emails, and the timeline already read.
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('company_website')->nullable()->after('company');
            $table->string('industry')->nullable()->after('company_website')->index();
            $table->unsignedInteger('employee_count')->nullable()->after('industry');
            $table->unsignedInteger('headcount_wanted')->nullable()->after('position_wanted');
            $table->string('hiring_timeline')->nullable()->after('headcount_wanted')->index();
            $table->string('preferred_contact_method')->nullable()->after('hiring_timeline');
            $table->dateTime('preferred_meeting_at')->nullable()->after('preferred_contact_method');
            $table->string('heard_about_us')->nullable()->after('preferred_meeting_at');

            // Which of the contact page's offers brought them in. Everything
            // before this arrived through the consultation form, so that is
            // what an existing row is.
            $table->string('request_type')->default('consultation')->after('id')->index();

            // Asked only by the sample-profiles request, which needs enough of
            // the role to put representative candidates in front of a client.
            $table->unsignedSmallInteger('years_experience')->nullable()->after('headcount_wanted');
            $table->text('required_skills')->nullable()->after('years_experience');
            $table->text('required_systems')->nullable()->after('required_skills');
            $table->string('preferred_schedule')->nullable()->after('required_systems');
            $table->date('target_start_date')->nullable()->after('preferred_schedule');
            $table->string('budget_note')->nullable()->after('target_start_date');
            $table->string('attachment_path')->nullable()->after('budget_note');
            $table->string('attachment_name')->nullable()->after('attachment_path');

            // The consultation form no longer insists on a paragraph, and the
            // scorecard and profile requests never asked for one.
            $table->text('message')->nullable()->change();
        });

        // Split what is already stored, so an old lead reads the same way a new
        // one does on any screen that shows the two halves.
        DB::table('contact_requests')
            ->select('id', 'name')
            ->orderBy('id')
            ->chunk(200, function ($leads): void {
                foreach ($leads as $lead) {
                    $name = trim((string) $lead->name);

                    if ($name === '') {
                        continue;
                    }

                    $at = strrpos($name, ' ');

                    DB::table('contact_requests')->where('id', $lead->id)->update([
                        'first_name' => $at === false ? $name : substr($name, 0, $at),
                        'last_name' => $at === false ? null : substr($name, $at + 1),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('contact_requests', function (Blueprint $table) {
            $table->dropIndex(['industry']);
            $table->dropIndex(['hiring_timeline']);
            $table->dropIndex(['request_type']);
            $table->dropColumn([
                'request_type',
                'years_experience',
                'required_skills',
                'required_systems',
                'preferred_schedule',
                'target_start_date',
                'budget_note',
                'attachment_path',
                'attachment_name',
                'first_name',
                'last_name',
                'company_website',
                'industry',
                'employee_count',
                'headcount_wanted',
                'hiring_timeline',
                'preferred_contact_method',
                'preferred_meeting_at',
                'heard_about_us',
            ]);

            $table->text('message')->nullable(false)->change();
        });
    }
};
