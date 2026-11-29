<?php

return [

    'mode' => env('AI_MODE', 'fake'),

    'timeout' => (int) env('AI_TIMEOUT', 60),

    'level_berpikir' => env('AI_LEVEL_BERPIKIR', 'low'),

    'base_url' => 'https://generativelanguage.googleapis.com/v1beta/models',

    'pertama' => [
        'api_key' => env('AI_PERTAMA_API_KEY'),
        'model' => env('AI_PERTAMA_MODEL'),
    ],

    'kedua' => [
        'api_key' => env('AI_KEDUA_API_KEY'),
        'model' => env('AI_KEDUA_MODEL'),
    ],

];
