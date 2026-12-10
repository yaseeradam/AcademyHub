<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
    ],

    'whatsapp' => [
        'provider'           => (env('WHATSAPP_TOKEN') && env('WHATSAPP_PHONE_NUMBER_ID')) ? 'meta' : env('WHATSAPP_PROVIDER', 'evolution'),
        'evolution_url'      => env('WHATSAPP_EVOLUTION_URL', 'http://whatsapp:8080'),
        'evolution_api_key'  => env('WHATSAPP_EVOLUTION_KEY', 'academyhub-wa-secret-key'),
        'evolution_instance' => env('WHATSAPP_EVOLUTION_INSTANCE', 'academyhub'),
        'api_key'            => env('WHATSAPP_API_KEY'),
        'token'              => env('WHATSAPP_TOKEN'),
        'phone_number_id'    => env('WHATSAPP_PHONE_NUMBER_ID'),
        'verify_token'       => env('WHATSAPP_VERIFY_TOKEN'),
        'monthly_free_limit' => (int) env('WHATSAPP_MONTHLY_FREE_LIMIT', 950),
    ],

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY'),
        'secret_key' => env('PAYSTACK_SECRET_KEY'),
    ],

    'groq' => [
        'key' => env('GROQ_API_KEYS') ?: env('GROQ_API_KEY'),
        'keys' => env('GROQ_API_KEYS'),
        'fallback_key' => env('GROQ_API_KEY'),
        'model' => env('GROQ_MODEL', 'qwen/qwen3.8-27b'),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEYS') ?: env('GEMINI_API_KEY'),
        'keys' => env('GEMINI_API_KEYS'),
        'fallback_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],

    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY'),
    ],

    'cohere' => [
        'key' => env('COHERE_API_KEY'),
    ],

    'browsershot' => [
        'node_binary' => env('BROWSERSHOT_NODE_BINARY'),
        'npm_binary'  => env('BROWSERSHOT_NPM_BINARY'),
        'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),
    ],

    'deploy' => [
        'cache_clear_key' => env('DEPLOY_CACHE_CLEAR_KEY'),
    ],

];
