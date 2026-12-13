<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sham Cash Payment Settings
    |--------------------------------------------------------------------------
    |
    | Settings for the only payment method for now (Sham Cash). Used to show
    | the account number, recipient name, and transfer instructions to the
    | user before creating a deposit request.
    |
    */

    'account_number' => env('SHAMCASH_ACCOUNT_NUMBER', '0000-0000-0000'),

    'recipient_name' => env('SHAMCASH_RECIPIENT_NAME', 'Mobile Ecommerce Store'),

    'instructions' => env(
        'SHAMCASH_INSTRUCTIONS',
        'Transfer the amount to the Sham Cash account above, then enter the transaction number and wait for admin approval.'
    ),

];
