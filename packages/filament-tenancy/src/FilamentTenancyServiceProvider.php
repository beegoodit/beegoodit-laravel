<?php

namespace BeegoodIT\FilamentTenancy;

use Illuminate\Support\ServiceProvider;

class FilamentTenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-tenancy.php', 'filament-tenancy');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/filament-tenancy.php' => config_path('filament-tenancy.php'),
        ], 'tenancy-config');

        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-tenancy');

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                \BeegoodIT\FilamentTenancy\Console\Commands\SeedDemoTeamCommand::class,
            ]);
        }

        // Publish migrations (order: create_teams → create_team_user → add_team_branding)
        $t = time();
        $this->publishes([
            __DIR__.'/../database/migrations/create_teams_table.php.stub' => database_path('migrations/'.date('Y_m_d_His', $t).'_create_teams_table.php'),
            __DIR__.'/../database/migrations/create_team_user_table.php.stub' => database_path('migrations/'.date('Y_m_d_His', $t + 1).'_create_team_user_table.php'),
            __DIR__.'/../database/migrations/add_team_branding.php.stub' => database_path('migrations/'.date('Y_m_d_His', $t + 2).'_add_team_branding.php'),
        ], 'tenancy-migrations');

        // For apps whose team table is older than the description; create_teams_table already has it.
        $this->publishes([
            __DIR__.'/../database/migrations/add_description_to_teams_table.php.stub' => database_path('migrations/'.date('Y_m_d_His', $t).'_add_description_to_teams_table.php'),
        ], 'tenancy-description-migration');
    }
}
