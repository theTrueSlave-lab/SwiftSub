<?php

/*
|--------------------------------------------------------------------------
| VTU Vendor Router Configuration
|--------------------------------------------------------------------------
*/

return [

    /*
     | When true, VendorRouterService simulates upstream fulfilment
     | (deterministic identity lookups, ~8% simulated vendor failures so
     | the auto-reversal path is observable). Flip to false once real
     | api_providers rows carry encrypted live credentials.
     */
    'sandbox' => env('VENDOR_SANDBOX', true),

    'airtime' => [
        'min' => 50,
        'max' => 50000,
    ],

    'electricity' => [
        'min' => 500,
    ],
];
