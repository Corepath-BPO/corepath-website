<?php

return [
    /*
     * Countries whose holidays appear on the calendar.
     */
    'enabled' => ['PH', 'US'],

    'countries' => [
        'PH' => [
            'label' => 'Philippines',

            // Fixed-date holidays: 'M-D' => name.
            'fixed' => [
                '1-1' => "New Year's Day",
                '4-9' => 'Araw ng Kagitingan',
                '5-1' => 'Labor Day',
                '6-12' => 'Independence Day',
                '8-21' => 'Ninoy Aquino Day',
                '11-1' => "All Saints' Day",
                '11-30' => 'Bonifacio Day',
                '12-8' => 'Feast of the Immaculate Conception',
                '12-25' => 'Christmas Day',
                '12-30' => 'Rizal Day',
                '12-31' => 'Last Day of the Year',
            ],

            // Nth weekday rules: [nth(1-4|'last'), weekday(0=Sun..6=Sat), month, name].
            'floating' => [
                ['last', 1, 8, 'National Heroes Day'],
            ],

            // Holy Week dates computed from Easter.
            'easter' => [
                -3 => 'Maundy Thursday',
                -2 => 'Good Friday',
                -1 => 'Black Saturday',
            ],

            // Proclaimed / movable holidays per year: 'YYYY' => ['M-D' => name].
            'movable' => [
                '2026' => [
                    '3-20' => "Eid'l Fitr (tentative)",
                    '5-27' => "Eid'l Adha (tentative)",
                ],
            ],
        ],

        'US' => [
            'label' => 'United States',

            'fixed' => [
                '1-1' => "New Year's Day",
                '6-19' => 'Juneteenth',
                '7-4' => 'Independence Day',
                '11-11' => 'Veterans Day',
                '12-24' => 'Christmas Eve',
                '12-25' => 'Christmas Day',
                '12-31' => "New Year's Eve",
            ],

            // Optional fifth element: days to add after resolving the weekday.
            'floating' => [
                [3, 1, 1, 'Martin Luther King Jr. Day'],
                [3, 1, 2, "Presidents' Day"],
                ['last', 1, 5, 'Memorial Day'],
                [1, 1, 9, 'Labor Day'],
                [2, 1, 10, "Columbus Day / Indigenous Peoples' Day"],
                [4, 4, 11, 'Thanksgiving Day'],
                [4, 4, 11, 'Day after Thanksgiving', 1],
            ],

            'easter' => [],

            'movable' => [],
        ],
    ],
];
