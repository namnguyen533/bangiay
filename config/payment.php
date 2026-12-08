<?php

return [
    'bank' => [
        'bank_id' => getenv('BANK_ID') ?: 'MB',
        'account_no' => getenv('BANK_ACCOUNT_NO') ?: '0377255125',
        'account_name' => getenv('BANK_ACCOUNT_NAME') ?: 'HA ANH QUAN',
        'name' => getenv('BANK_NAME') ?: 'MBBANK',
    ],
    'webhook' => [
        'secret' => getenv('PAYMENT_WEBHOOK_SECRET') ?: 'a195cfcc150b347338c5cc831c7bda4e482f392d5943e4f4fdb2fb698b6b5179',
        'signature_header' => getenv('PAYMENT_SIGNATURE_HEADER') ?: 'X-Signature',
    ],
    'qr_template' => getenv('VIETQR_TEMPLATE') ?: 'compact2',
    'expiry_minutes' => 30,
];
