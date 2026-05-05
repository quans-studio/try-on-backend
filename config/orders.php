<?php

return [
    /*
    | Password for viewing the orders list web page (/orders).
    | Replace with your own 32-char secret, or move it to .env if needed.
    */
    'view_password' => 'k7mP2nQ9wR4xL1vB8cH0jF5sD3aZ6yXq',

    'moderation' => [
        'model' => env('ORDER_MODERATION_MODEL', 'qwen/qwen3.5-9b'),
        'timeout' => (int) env('ORDER_MODERATION_TIMEOUT', 120),
        // Enough for JSON; prevents reasoning models from spending the whole budget on hidden chain-of-thought.
        'max_tokens' => (int) env('ORDER_MODERATION_MAX_TOKENS', 256),
        // OpenRouter: effort "none" disables reasoning; the answer is more likely to be in message.content.
        'reasoning_effort' => env('ORDER_MODERATION_REASONING_EFFORT', 'none'),
        'provider_options' => [],
        'unsafe_user_message' => env(
            'ORDER_MODERATION_UNSAFE_MESSAGE',
            'The image contains disallowed content. Please replace the source image and try again.',
        ),
    ],

    'internal_error_message' => env(
        'ORDER_INTERNAL_ERROR_MESSAGE',
        'Internal processing error.',
    ),
];
