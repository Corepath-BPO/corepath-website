<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'microsoft_graph' => [
        'tenant_id' => env('MICROSOFT_TENANT_ID'),
        'client_id' => env('MICROSOFT_CLIENT_ID'),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
        'mailbox' => env('MICROSOFT_MAILBOX'),
        // Read hosts' Outlook free/busy and write booked calls into their
        // calendars. Off until the app has Calendars.ReadWrite (application),
        // admin-consented; until then bookings email an .ics invite instead.
        'calendar_sync' => (bool) env('MICROSOFT_CALENDAR_SYNC', false),
    ],

    // Signs the booking webhooks CoreSched sends. Issued by CoreSched when its
    // API key is pointed at this app; until it is set, deliveries answer 503.
    'coresched' => [
        'webhook_secret' => env('CORESCHED_WEBHOOK_SECRET'),
        'timestamp_tolerance' => (int) env('CORESCHED_TIMESTAMP_TOLERANCE', 300),
    ],

    'resume_screening' => [
        'provider' => env('RESUME_SCREENING_PROVIDER', 'openai'),
        'openai' => [
            'key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_SCREENING_MODEL', 'gpt-4o'),
        ],
        'claude' => [
            'key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_SCREENING_MODEL', 'claude-opus-4-8'),
        ],
    ],

];
