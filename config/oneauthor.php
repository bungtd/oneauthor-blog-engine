<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OneAuthor Blog Engine Configuration
    |--------------------------------------------------------------------------
    |
    | Core configuration for the OneAuthor blog engine features.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Stats Configuration
    |--------------------------------------------------------------------------
    */
    'stats' => [

        /*
         * Whether views are hidden from public-facing stats.
         * When true, only admin dashboard shows view counts.
         */
        'views_hidden_public' => env('ONEAUTHOR_VIEWS_HIDDEN_PUBLIC', true),

    ],

    /*
    |--------------------------------------------------------------------------
    | Push Notifications Configuration
    |--------------------------------------------------------------------------
    */
    'push' => [

        /*
         * Maximum number of push notifications per day per blog.
         * Prevents notification spam to subscribers.
         */
        'max_per_day' => env('ONEAUTHOR_PUSH_MAX_PER_DAY', 3),

        /*
         * Number of article reads before showing the soft prompt.
         */
        'soft_prompt_after_articles' => env('ONEAUTHOR_PUSH_PROMPT_ARTICLES', 2),

        /*
         * Scroll percentage threshold (0-100) before showing the soft prompt.
         */
        'soft_prompt_after_scroll' => env('ONEAUTHOR_PUSH_PROMPT_SCROLL', 60),

        /*
         * VAPID keys for Web Push notifications.
         * Generate with: vendor/bin/vapid generate
         */
        'vapid_public_key' => env('ONEAUTHOR_VAPID_PUBLIC_KEY', ''),
        'vapid_private_key' => env('ONEAUTHOR_VAPID_PRIVATE_KEY', ''),

    ],

    /*
    |--------------------------------------------------------------------------
    | Interstitial Configuration
    |--------------------------------------------------------------------------
    */
    'interstitial' => [

        /*
         * Whether interstitial content (popups, overlays) is enabled.
         */
        'enabled' => env('ONEAUTHOR_INTERSTITIAL_ENABLED', false),

    ],

    /*
    |--------------------------------------------------------------------------
    | AdSense Configuration
    |--------------------------------------------------------------------------
    */
    'adsense' => [

        /*
         * AdSense approval mode for new blogs.
         * Options: 'auto', 'manual', 'disabled'
         * 'auto'   - Automatically inject AdSense code on approval
         * 'manual' - Admin must manually place ad codes
         * 'disabled' - AdSense integration is off
         */
        'approval_mode' => env('ONEAUTHOR_ADSENSE_APPROVAL_MODE', 'manual'),

    ],

    /*
    |--------------------------------------------------------------------------
    | Related Articles Configuration
    |--------------------------------------------------------------------------
    */
    'related' => [

        /*
         * Whether to use pgvector similarity for related articles
         * when available. Falls back to category/tag matching.
         */
        'vector_enabled' => env('ONEAUTHOR_RELATED_VECTOR_ENABLED', false),

        /*
         * Number of related articles to display.
         */
        'limit' => env('ONEAUTHOR_RELATED_LIMIT', 4),

    ],

    /*
    |--------------------------------------------------------------------------
    | Email Digest Configuration
    |--------------------------------------------------------------------------
    */
    'digest' => [

        /*
         * Maximum number of articles in a digest email.
         */
        'max_articles' => env('ONEAUTHOR_DIGEST_MAX_ARTICLES', 10),

    ],

];
