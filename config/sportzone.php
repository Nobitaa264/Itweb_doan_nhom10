<?php

return [
    'deposit_rate' => (float) env('BOOKING_DEPOSIT_RATE', 0.50),
    'cancel_free_hours' => 24,
    'max_no_show_before_restrict' => 3,
    'no_show_grace_minutes' => 15,
    'max_advance_days' => 30,

    'vnpay' => [
        'tmn_code' => trim((string) env('VNPAY_TMN_CODE', '')),
        'hash_secret' => trim((string) env('VNPAY_HASH_SECRET', '')),
        'payment_url' => trim((string) env('VNPAY_PAYMENT_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html')),
        'return_url' => trim((string) env('VNPAY_RETURN_URL', '')),
        'ipn_url' => trim((string) env('VNPAY_IPN_URL', '')),
    ],
];
