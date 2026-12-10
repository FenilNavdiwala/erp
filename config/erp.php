<?php

return [
    'company_name' => env('COMPANY_NAME', 'Kranti Engineers'),
    'company_address' => env('COMPANY_ADDRESS', 'Motor Repair Workshop'),
    'company_phone' => env('COMPANY_PHONE', ''),
    'company_gstin' => env('COMPANY_GSTIN', ''),
    'default_gst_percent' => (float) env('DEFAULT_GST_PERCENT', 18),
    'default_warranty_days' => (int) env('DEFAULT_WARRANTY_DAYS', 90),
];
