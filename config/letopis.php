<?php

return [
    /*
     * Base URL of your Letopis instance, e.g. https://letopis.example.com
     */
    'base_url' => env('LETOPIS_BASE_URL', ''),

    /*
     * API key (Bearer token). Tenant is derived from the key server-side.
     */
    'api_key' => env('LETOPIS_API_KEY', ''),

    /*
     * Default source identifier included in every ingest request and activity.
     * Identifies which application/service is writing the history.
     * Typically set to the application name; override per-request via ->source('...').
     */
    'source' => env('LETOPIS_SOURCE', env('APP_NAME', 'laravel')),

    /*
     * Default reliability mode: strict | durable | fast
     * Can be overridden per-request via ->strict(), ->durable(), ->fast().
     * null = use the server's collection-level default (recommended).
     */
    'default_mode' => env('LETOPIS_MODE'),

    /*
     * HTTP request timeout in seconds.
     */
    'timeout' => env('LETOPIS_TIMEOUT', 30),

    /*
     * Automatic retry for transient network errors.
     * Set times to 0 to disable retries.
     */
    'retry' => [
        'times' => 3,
        'sleep' => 200,  // milliseconds between retries
    ],

    /*
     * Eloquent model observers.
     *
     * List model classes here to automatically record their changes to Letopis
     * without modifying the models themselves. Each model class maps to a config
     * array that controls how events are recorded.
     *
     * Alternatively, add the HasLetopisHistory trait directly to the model for
     * method-based configuration (see docs).
     *
     * Supported config keys:
     *   collection   string|callable($model): string  — Letopis collection name.
     *                                                    Default: the model's table name.
     *   entity_id    string|callable($model): string  — Attribute name or callable.
     *                                                    Default: primary key value.
     *   source       string|callable($model): ?string — Overrides the global 'source'.
     *                                                    Default: global 'source' above.
     *   author_id    callable($model): ?string        — Callable that returns the author.
     *                                                    Default: null (omitted).
     *   mode         'strict'|'durable'|'fast'|null   — Reliability mode for this model.
     *                                                    Default: SDK default_mode.
     *   exclude      string[]                         — Attribute names to skip.
     *                                                    Default: [].
     *   meta         array|callable($model): array    — Extra metadata to attach.
     *                                                    Default: [].
     *   events       string[]                         — Which events to observe:
     *                                                    'created', 'updated', 'deleted'.
     *                                                    Default: all three.
     *   after_commit bool                             — Fire after DB transaction commits.
     *                                                    Default: true.
     */
    'observe' => [
        // \App\Models\Deal::class => [
        //     'collection' => 'crm.deals',
        //     'entity_id'  => 'id',
        //     'exclude'    => ['password', 'remember_token'],
        //     'author_id'  => fn ($model) => auth()->id(),
        //     'mode'       => 'durable',
        //     'after_commit' => true,
        // ],
    ],
];
