<?php

/*
|--------------------------------------------------------------------------
| Case Studies
|--------------------------------------------------------------------------
|
| The /case-studies page. It ships with no entries: a case study is a claim
| about a real client, so nothing is written here until there is an outcome
| somebody has agreed can be published.
|
| While 'entries' is empty the route answers 404 and the sitemap leaves the
| page out. Adding the first entry publishes the page, puts it in the sitemap,
| and shows the footer link.
|
| An entry looks like this:
|
|   [
|       'slug' => 'regional-property-manager',        // stable, lowercase
|       'client' => 'Regional property management company',  // named or described
|       'industry' => 'Property Management',
|       'headline' => 'Four coordinators, one U.S.-hours desk',
|       'summary' => 'One sentence for the card and the meta description.',
|       'challenge' => ['Paragraph.', 'Paragraph.'],
|       'approach' => ['Paragraph.', 'Paragraph.'],
|       'outcomes' => [
|           ['label' => 'Work orders closed same day', 'value' => '...'],
|       ],
|       'quote' => ['text' => '...', 'attribution' => 'Role, Company'],
|       'roles' => ['work-order-coordinator'],       // keys from config/roles.php
|   ]
|
| Every number in 'outcomes' has to be one the client has confirmed. An
| unverifiable figure on this page is a liability, not a marketing asset.
|
*/

return [

    'page' => [
        'eyebrow' => 'Case studies',
        'headline' => 'What a dedicated offshore team changed.',
        'highlight' => 'offshore team',
        'text' => 'How U.S. construction, property management, and home-services companies use office-based offshore employees to add capacity without adding local headcount.',
        'cta' => [
            'heading' => 'Want the same for your operation?',
            'text' => 'Tell us which work is backing up and we will show you what the role would look like.',
            'label' => 'Book a Consultation',
        ],
    ],

    'entries' => [
        //
    ],

];
