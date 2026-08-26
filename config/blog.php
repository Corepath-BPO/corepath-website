<?php

/*
|--------------------------------------------------------------------------
| Blog Conversion
|--------------------------------------------------------------------------
|
| What a published article is allowed to offer a reader beyond the article
| itself. The service and case-study links an article carries are chosen per
| post in the editor; this file defines the one thing that is not a page on
| this site -- the downloadable checklists.
|
| A checklist is published by dropping its PDF into public/downloads under the
| filename below. Until the file is there the offer hides itself rather than
| handing out a link that 404s, exactly as App\Support\RoleScorecard does for
| the scorecard on the contact page. Adding a checklist to this list therefore
| costs a deploy; publishing one does not.
|
*/

return [

    'checklists' => [

        'offshore-readiness' => [
            'title' => 'The Offshore Readiness Checklist',
            // Shown on the in-article offer. One sentence: it sits beside a
            // form, and a paragraph there reads as an obstacle.
            'summary' => 'The 24 things to have settled — process documentation, systems access, schedule overlap, and hand-off points — before your first offshore employee starts.',
            'file' => 'downloads/offshore-readiness-checklist.pdf',
        ],

        'role-handoff' => [
            'title' => 'The Role Hand-off Checklist',
            'summary' => 'Everything to transfer in the first thirty days of a new offshore role, in the order it has to happen, so the work moves without stalling your local team.',
            'file' => 'downloads/role-handoff-checklist.pdf',
        ],

        'offshore-cost-worksheet' => [
            'title' => 'The Offshore Cost Comparison Worksheet',
            'summary' => 'Line up the true cost of a U.S. hire — salary, benefits, payroll tax, equipment, space, and turnover — against a dedicated offshore employee.',
            'file' => 'downloads/offshore-cost-comparison-worksheet.pdf',
        ],

    ],

];
