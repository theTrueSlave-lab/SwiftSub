<?php

/*
|--------------------------------------------------------------------------
| KYC verification provider (tier upgrades)
|--------------------------------------------------------------------------
| 'sandbox' validates BVN/NIN FORMAT only and records provider="sandbox" on
| every row — fine for development, NOT for production. When you get
| credentials (Prembly/Youverify/VerifyMe/Smile), set the provider here +
| its API keys in .env and a live driver will be wired into KycService.
*/

return [
    'provider' => env('KYC_PROVIDER', 'sandbox'),
];
