<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Approvers
    |--------------------------------------------------------------------------
    |
    | Who may read cash advance requests and rule on them, by email address.
    |
    | Deliberately not a module grant. Admin access here is `is_admin` plus a
    | `module_access` list, and the Company module owns the `users` route
    | group -- so whoever administers accounts can add any module to any
    | account, including their own. That makes a module a visibility boundary
    | and not a confidential one, which is the opposite of what these requests
    | need: an IT administrator maintains the accounts but has no business
    | reading what a colleague asked to borrow, or why.
    |
    | An email listed here cannot be granted from inside the application. It
    | takes deployment access to change, and the change leaves a trail in the
    | repository.
    |
    */

    'approvers' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CASH_ADVANCE_APPROVERS', 'john@corepathbpo.com')),
    ))),

];
