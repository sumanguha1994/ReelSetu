<?php

return [
    // Voluntary support (coffee). No payments, no gateway, no tracking.
    'upi_id' => env('SUPPORT_UPI_ID', ''),
    'upi_name' => env('SUPPORT_UPI_NAME', 'ReelSetu'),
    'qr_image' => env('SUPPORT_QR_IMAGE', 'images/support-upi-qr.png'),
    'community_price' => (int) env('SUPPORT_COMMUNITY_PRICE', 199),
    'email' => env('SUPPORT_EMAIL', ''),
    'phone' => env('SUPPORT_PHONE', ''), // WhatsApp number, e.g. 919876543210 (no + or spaces)
];
