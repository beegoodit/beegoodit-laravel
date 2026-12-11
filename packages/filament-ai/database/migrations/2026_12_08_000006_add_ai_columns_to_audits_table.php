<?php

declare(strict_types=1);

use BeegoodIT\FilamentAi\Audit\AuditColumns;
use Illuminate\Database\Migrations\Migration;

/**
 * Adds the AI columns to owen-it/laravel-auditing's audits table. Does nothing
 * while that table does not exist: a host that installs owen-it later adds the
 * columns in its own audits migration with AuditColumns::add().
 */
return new class extends Migration
{
    public function up(): void
    {
        AuditColumns::addMissing();
    }

    public function down(): void
    {
        AuditColumns::drop();
    }
};
