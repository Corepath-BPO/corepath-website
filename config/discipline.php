<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Filing email CC
    |--------------------------------------------------------------------------
    |
    | Who is copied, by default, on the email an employee receives when a
    | disciplinary record is filed against them. The filing form starts from
    | this list; HR and admins may change it for a filing, supervisors may not.
    |
    */

    'cc_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DISCIPLINE_CC_EMAILS', 'john@corepathbpo.com,hr@corepathbpo.com')),
    ))),

];
