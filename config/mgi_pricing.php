<?php

return [
    'currency' => 'ZMW',

    'membership' => [
        'amount' => (float) env('MGI_MEMBERSHIP_AMOUNT', 20),
    ],

    'masterclass' => [
        'amount' => (float) env('MGI_MASTERCLASS_AMOUNT', 120),
    ],
];

