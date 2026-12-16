<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    */

    'default_provider' => 'openai',

    'default_model' => null,

    'default_mode' => 'ask',

    'timeout' => 120,

    /*
    |--------------------------------------------------------------------------
    | Chat
    |--------------------------------------------------------------------------
    */

    'chat' => [
        'streaming' => true,
        /*
         * Models offered in the composer select. Values are both option value
         * and label unless you use ['id' => 'Label'] pairs.
         */
        'models' => [
            'gpt-4o-mini',
            'gpt-4o',
            'gpt-4.1-mini',
            'gpt-4.1',
            'gpt-5-mini',
            'gpt-5',
            'claude-haiku-4-5',
            'claude-sonnet-4-5',
            'claude-opus-4-5',
            'gemini-2.5-flash',
            'gemini-2.5-pro',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Attachments (private disk — local or S3 via FILESYSTEM_DISK)
    |--------------------------------------------------------------------------
    */

    'attachments' => [
        'disk' => env('FILAMENT_AI_ATTACHMENTS_DISK', env('FILESYSTEM_DISK', 'local')),
        'directory' => 'filament-ai/chat-attachments',
        'max_files' => 10,
        'max_size_kb' => 25600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limit
    |--------------------------------------------------------------------------
    */

    'rate_limit' => [
        'daily_per_user' => 200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    |
    | null / empty → any authenticated user. Set a Gate ability or Spatie
    | permission name to restrict (e.g. filament-ai.manage-settings).
    |
    */

    'permissions' => [
        'manage_settings' => null,
        'use_assistant' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy subject model
    |--------------------------------------------------------------------------
    |
    | Eloquent class written into subject_type when a migration copies an
    | existing site_id or tenant_id. Required only when those columns hold
    | non-null ids. Null ids stay a null subject.
    |
    */

    'subject_model' => null,

    /*
    |--------------------------------------------------------------------------
    | Legacy tenant column
    |--------------------------------------------------------------------------
    |
    | Column copied by the subject migration when it still exists. Also the
    | default column for tool scopeTenant()/scopeSite() against host tables
    | (TallCMS CMS rows use site_id). AI settings no longer store this column.
    |
    */

    'tenant_column' => 'tenant_id',

    /*
    |--------------------------------------------------------------------------
    | User key type
    |--------------------------------------------------------------------------
    |
    | Column type for created_by_user_id on MCP tokens. Set before the first
    | migrate of that table (or run the alter migration after changing).
    |
    | int  (default) — unsignedBigInteger — stock Laravel users
    | uuid           — uuid column — BeeGood HasUuids users, etc.
    |
    */

    'user_key_type' => 'int',

    /*
    |--------------------------------------------------------------------------
    | Tenant resolver
    |--------------------------------------------------------------------------
    |
    | Invokable class-string or callable returning an Eloquent model or null.
    | null → no scope (one installation-wide settings row).
    |
    */

    'tenant_resolver' => null,

    /*
    |--------------------------------------------------------------------------
    | Remote MCP (soft peer: laravel/mcp)
    |--------------------------------------------------------------------------
    |
    | When laravel/mcp is missing the app still boots; Settings warns and the
    | endpoint is not registered. Token carries tenant scope.
    |
    */

    'mcp' => [
        'enabled_by_default' => false,
        'path' => '/ai/mcp',
        'server_name' => 'Filament AI',
        'tokens_table' => 'beegoodit_filament_ai_mcp_tokens',
        'token_prefix' => 'fa_mcp_',
        'rate_limit' => [
            'per_token_per_minute' => 120,
            'per_tenant_per_minute' => 600,
            'tools_call_per_minute' => 60,
        ],
        /*
         * Optional invokable class-string or callable:
         * ($request, McpToken $token, Setting $settings, Authenticatable $user): void
         * Use a class-string for config:cache (Closures are not serializable).
         */
        'after_authenticate' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit of what the AI changed (optional: owen-it/laravel-auditing)
    |--------------------------------------------------------------------------
    |
    | With owen-it/laravel-auditing installed, every change an AI tool call
    | saves on an Auditable model is recorded with the conversation or MCP
    | token, the tool call, provider and model, and the chat can revert it.
    | Without it the app works; the write tools then change records without a
    | record, and Settings says so.
    |
    */

    'audit' => [
        /*
         * Invokable class-string: (?Model $record, string $type, string $id, Model $audit): ?array{label: string, url?: string|null}
         * Names a changed record for a person and links to its page. Without a record it no longer
         * exists: Audit\AuditedValues reads its name from the recorded changes.
         */
        'describe_record' => null,
        /*
         * Invokable class-string: (Authenticatable $user, ?Model $record, Model $audit): bool
         * Whether the person may revert this change. Without it the record's policy decides
         * (delete for a creation, update for an update, create for a deletion).
         */
        'authorize_revert' => null,
        /*
         * Invokable class-string: (Model $record, Collection $reverting, Model $audit): bool
         * Whether a record the AI created has something on it by now that deleting it would take
         * along (a Project's Tasks, a Task's comments). Such a record is left as it is. $reverting are
         * the audit rows taken back together: records they created do not count. Asked before anything
         * is taken back, and again just before the deletion.
         */
        'created_record_in_use' => null,
        /*
         * Invokable class-string: (Model $record): bool
         * Whether a record still fits with its old values, which are set on it but not saved yet (dirty):
         * false leaves it as it is, e.g. a Task whose old board column is gone.
         */
        'old_values_fit' => null,
        /*
         * Invokable class-string: (Model $record): bool
         * Whether what the AI deleted is there again by other means, e.g. a link someone has set anew.
         * $record is the deleted one, not saved yet. Nothing is created then, and the change counts as reverted.
         */
        'deleted_record_is_back' => null,
    ],

];
