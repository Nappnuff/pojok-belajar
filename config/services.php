<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    ],

    'ollama' => [
        // Sengaja bukan OLLAMA_HOST: nama itu dipakai Ollama sendiri di variabel sistem.
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5:7b'),
        'embedding_model' => env('OLLAMA_EMBEDDING_MODEL', 'bge-m3'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 300),
        'num_ctx' => (int) env('OLLAMA_NUM_CTX', 4096),
        'max_tokens' => (int) env('OLLAMA_MAX_TOKENS', 600),
        'temperature' => (float) env('OLLAMA_TEMPERATURE', 0.5),
        'keep_alive' => env('OLLAMA_KEEP_ALIVE', '30m'),
        'query_prefix' => env('OLLAMA_EMBED_QUERY_PREFIX', ''),
        'document_prefix' => env('OLLAMA_EMBED_DOCUMENT_PREFIX', ''),
    ],

    'rag' => [
        'top_k' => (int) env('RAG_TOP_K', 4),
        'min_score' => (float) env('RAG_MIN_SCORE', 0.55),
    ],

    'teacher' => [
        'password' => env('TEACHER_PASSWORD'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
