<?php

namespace BeegoodIT\EloquentUserstamps;

use BeegoodIT\EloquentUserstamps\Schema\UserstampColumns;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ServiceProvider;

class EloquentUserstampsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerBlueprintMacros();
    }

    public function boot(): void
    {
        // Publish migration stub
        $this->publishes([
            __DIR__.'/../database/migrations/add_userstamps_columns.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_add_userstamps_columns.php'),
        ], 'eloquent-userstamps-migrations');
    }

    /**
     * `$table->userstamps()` follows the host's user key, as `morphs()` follows
     * the host's morph key type; the named variants force a type.
     */
    private function registerBlueprintMacros(): void
    {
        Blueprint::macro('userstamps', function (): UserstampColumns {
            /** @var Blueprint $this */
            return UserstampColumns::add($this);
        });

        Blueprint::macro('numericUserstamps', function (): UserstampColumns {
            /** @var Blueprint $this */
            return UserstampColumns::add($this, UserstampColumns::TYPE_NUMERIC);
        });

        Blueprint::macro('uuidUserstamps', function (): UserstampColumns {
            /** @var Blueprint $this */
            return UserstampColumns::add($this, UserstampColumns::TYPE_UUID);
        });

        Blueprint::macro('ulidUserstamps', function (): UserstampColumns {
            /** @var Blueprint $this */
            return UserstampColumns::add($this, UserstampColumns::TYPE_ULID);
        });

        Blueprint::macro('dropUserstamps', function (): void {
            /** @var Blueprint $this */
            UserstampColumns::drop($this);
        });
    }
}
