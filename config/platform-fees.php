<?php
return [
    'only' => env('PLATFORM_FEE_ONLY', true),
    'merchant_id' => '2059756',
    // Public identity pins checkout to the Swiftmynd merchant selected by the owner.
    'public_key' => env('PAYSTACK_FEE_PUBLIC_KEY', 'pk_live_143c0231b0c9a3903abb6f89f2e32b03e76be8e3'),
    'secret_key' => env('PAYSTACK_FEE_SECRET_KEY'),
];
