<?php

return [
    'idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 120),
    'absolute_minutes' => (int) env('ADMIN_ABSOLUTE_MINUTES', 720),
    'confirmation_seconds' => (int) env('ADMIN_CONFIRMATION_SECONDS', 900),
    'challenge_seconds' => (int) env('ADMIN_CHALLENGE_SECONDS', 300),
    'password_min' => (int) env('ADMIN_PASSWORD_MIN', 12),
    'reset_mailer' => env('ADMIN_RESET_MAILER'),
    'required_two_factor_roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_2FA_ROLES', 'super-admin,administrator'))))),
    'limits' => [
        'login' => (int) env('ADMIN_LOGIN_LIMIT', 5),
        'login_ip' => (int) env('ADMIN_LOGIN_IP_LIMIT', 30),
        'challenge' => (int) env('ADMIN_CHALLENGE_LIMIT', 5),
        'reset' => (int) env('ADMIN_RESET_LIMIT', 3),
        'reset_ip' => (int) env('ADMIN_RESET_IP_LIMIT', 15),
        'confirmation' => (int) env('ADMIN_CONFIRMATION_LIMIT', 5),
        'security' => (int) env('ADMIN_SECURITY_LIMIT', 15),
    ],
];
