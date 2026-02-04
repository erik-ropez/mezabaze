<?php

return [

    'url' => env('MEZABAZE_URL'),
    'username' => env('MEZABAZE_USERNAME'),
    'password' => env('MEZABAZE_PASSWORD'),

    'user_agent' => env('MEZABAZE_USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36'),

    'wait_seconds' => env('MEZABAZE_WAIT_SECONDS', 5),
];
