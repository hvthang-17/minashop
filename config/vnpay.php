<?php

return [
    'vnp_TmnCode' => env('VNP_TMN_CODE'),
    'vnp_HashSecret' => env('VNP_HASH_SECRET'),
    'vnp_Url' => env('VNP_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
    'api_url' => env('VNP_API_URL', 'https://sandbox.vnpayment.vn/merchant_webapi/api/transaction'),
    'merchant_ip' => env('VNP_MERCHANT_IP', '127.0.0.1'),
    'vnp_ReturnUrl' => env('VNP_RETURN_URL'),
];
