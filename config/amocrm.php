<?php

return [
    'amoCRM' => [
        'client_id' => env('AMOCRM_CLIENT_ID'),
        'client_secret' => env('AMOCRM_CLIENT_SECRET'),
        'account_domain' => env('AMOCRM_ACCOUNT_DOMAIN'),
        'access_token' => env('AMOCRM_ACCESS_TOKEN'),
        'company_id' => (int) env('AMOCRM_COMPANY_ID', 0),
        'contact_id' => (int) env('AMOCRM_CONTACT_ID', 0),
    ],
    'custom_fields' => [
        'text' => (int) env('AMOCRM_FIELD_TEXT', 1170693),
        'numeric' => (int) env('AMOCRM_FIELD_NUMERIC', 1170695),
        'numeric2' => (int) env('AMOCRM_FIELD_NUMERIC2', 1174465),
        'sum' => (int) env('AMOCRM_FIELD_SUM', 1174059),
        'date' => (int) env('AMOCRM_FIELD_DATE', 1170697),
        'select' => (int) env('AMOCRM_FIELD_SELECT', 1170699),
    ]
];
