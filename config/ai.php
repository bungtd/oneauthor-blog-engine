<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Editorial Studio Configuration
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Default Provider Settings
    |--------------------------------------------------------------------------
    */
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'deepseek'),
    'default_model' => env('AI_DEFAULT_MODEL', 'deepseek-chat'),

    /*
    |--------------------------------------------------------------------------
    | Token Saving Mode
    |--------------------------------------------------------------------------
    | When enabled, uses compact blog profiles and minimal prompt structures
    | to reduce AI API costs. Disable for maximum quality at higher cost.
    */
    'token_saving_mode' => env('AI_TOKEN_SAVING_MODE', true),

    /*
    |--------------------------------------------------------------------------
    | Quality Gate
    |--------------------------------------------------------------------------
    */
    'quality' => [
        'threshold_auto_schedule' => env('AI_QUALITY_THRESHOLD', 85),
        'threshold_needs_review' => 70,
        'rule_based_first' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Generation Limits
    |--------------------------------------------------------------------------
    */
    'limits' => [
        'max_retry_attempts' => env('AI_MAX_RETRY_ATTEMPTS', 3),
        'timeout_seconds' => env('AI_TIMEOUT_SECONDS', 120),
        'max_sources_per_article' => 3,
        'max_source_bullets' => 5,
        'daily_min_articles' => 10,
        'daily_max_articles' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | High-Risk Topic Categories (HomeNestGuide defaults)
    |--------------------------------------------------------------------------
    */
    'high_risk_topics' => [
        'electrical repair',
        'gas leak',
        'carbon monoxide',
        'fire safety technical instructions',
        'roof repair at height',
        'foundation damage',
        'structural damage',
        'mold remediation',
        'asbestos',
        'lead paint',
        'major plumbing repair',
    ],

    /*
    |--------------------------------------------------------------------------
    | Value-Add Content Types
    |--------------------------------------------------------------------------
    */
    'value_add_types' => [
        'checklist',
        'comparison_table',
        'decision_table',
        'common_mistakes',
        'safety_note',
        'when_to_call_professional',
        'practical_examples',
        'cost_factors',
        'faq_from_real_questions',
        'source_backed_explanation',
    ],

    /*
    |--------------------------------------------------------------------------
    | Rejection Criteria
    |--------------------------------------------------------------------------
    */
    'rejection_criteria' => [
        'keyword_stuffing',
        'copied_content',
        'fake_data',
        'fake_prices',
        'fake_expert_claims',
        'dangerous_instructions',
        'filler_paragraphs',
        'duplicate_search_intent',
        'generic_ai_writing',
        'unsupported_claims',
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching (for provider/model lookups)
    |--------------------------------------------------------------------------
    */
    'cache_ttl' => env('AI_CACHE_TTL', 3600),

];
