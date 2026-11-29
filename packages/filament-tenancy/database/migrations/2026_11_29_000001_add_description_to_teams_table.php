<?php

use BeegoodIT\FilamentTenancy\Support\TeamTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the translatable Team description to apps that created their teams
 * table before the description existed. Apps that already have the column
 * (from the create template or the earlier publishable migration) are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = TeamTable::name();

        if (! Schema::hasTable($table) || Schema::hasColumn($table, 'description')) {
            return;
        }

        Schema::table($table, function (Blueprint $table): void {
            $table->jsonb('description')->nullable();
        });
    }

    public function down(): void
    {
        $table = TeamTable::name();

        if (Schema::hasTable($table) && Schema::hasColumn($table, 'description')) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('description');
            });
        }
    }
};
