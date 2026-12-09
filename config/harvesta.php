<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Store credit (utang)
    |--------------------------------------------------------------------------
    |
    | default_credit_limit: the utang limit given to a new customer, in pesos.
    | credit_days: days after an utang sale before it falls due ("until harvest").
    |
    */

    'default_credit_limit' => (float) env('HARVESTA_DEFAULT_CREDIT_LIMIT', 10000),

    'credit_days' => (int) env('HARVESTA_CREDIT_DAYS', 90),

    /*
    |--------------------------------------------------------------------------
    | Money display
    |--------------------------------------------------------------------------
    */

    'currency_symbol' => '₱',

];
