<?php

namespace BeegoodIT\EloquentRichCrud;

use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use ReflectionClass;
use RuntimeException;
use Throwable;

/**
 * Guard model writes and dispatch them through domain actions.
 *
 * @mixin Model
 */
trait Provisionable
{
    public bool $allowEloquentCreate = false;

    public bool $allowEloquentUpdate = false;

    public bool $allowEloquentDelete = false;

    protected static function guardsCreates(): bool
    {
        return true;
    }

    protected static function guardsUpdates(): bool
    {
        return true;
    }

    protected static function guardsDeletes(): bool
    {
        return true;
    }

    protected static function bootProvisionable(): void
    {
        static::creating(function (Model $model): void {
            /** @var Model&Provisionable $model */
            if (! static::guardsCreates() || $model->allowEloquentCreate) {
                return;
            }

            throw MustUseProvision::for($model);
        });

        static::updating(function (Model $model): void {
            /** @var Model&Provisionable $model */
            if (! static::guardsUpdates() || $model->allowEloquentUpdate) {
                return;
            }

            throw MustUseRevise::for($model);
        });

        static::deleting(function (Model $model): void {
            /** @var Model&Provisionable $model */
            if (! static::guardsDeletes() || $model->allowEloquentDelete) {
                return;
            }

            throw MustUseDeprovision::for($model);
        });
    }

    public static function provision(mixed ...$arguments): mixed
    {
        return static::runDomainAction('provision', ...$arguments);
    }

    public function revise(mixed ...$arguments): static
    {
        static::runDomainAction('revise', $this, ...$arguments);

        return $this;
    }

    public function deprovision(mixed ...$arguments): mixed
    {
        return static::runDomainAction('deprovision', $this, ...$arguments);
    }

    /**
     * Persist this unsaved model past the creating guard.
     */
    public function createAllowed(): bool
    {
        $this->allowEloquentCreate = true;

        try {
            return $this->save();
        } finally {
            $this->allowEloquentCreate = false;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateAllowed(array $attributes = []): bool
    {
        if (! $this->exists) {
            return false;
        }

        $this->allowEloquentUpdate = true;

        try {
            if ($this->fill($attributes)->save()) {
                return true;
            }

            $this->discardChanges();

            return false;
        } catch (Throwable $exception) {
            $this->discardChanges();

            throw $exception;
        } finally {
            $this->allowEloquentUpdate = false;
        }
    }

    /**
     * Delete this model past the deleting guard.
     */
    public function deleteAllowed(): bool
    {
        $this->allowEloquentDelete = true;

        try {
            return (bool) $this->delete();
        } finally {
            $this->allowEloquentDelete = false;
        }
    }

    /**
     * @return class-string
     */
    protected static function provisionActionClass(): string
    {
        return static::domainActionClass('Provision');
    }

    /**
     * @return class-string
     */
    protected static function reviseActionClass(): string
    {
        return static::domainActionClass('Revise');
    }

    /**
     * @return class-string
     */
    protected static function deprovisionActionClass(): string
    {
        return static::domainActionClass('Deprovision');
    }

    /**
     * @return class-string
     */
    protected static function domainActionClass(string $verb): string
    {
        $namespace = (new ReflectionClass(static::class))->getNamespaceName();
        $name = $verb.class_basename(static::class);

        if (str_ends_with($namespace, '\\Models')) {
            $action = substr($namespace, 0, -7).'\\Actions\\'.$name;

            if (class_exists($action)) {
                return $action;
            }
        }

        /** @var class-string $class */
        $class = ltrim($namespace.'\\'.$name, '\\');

        return $class;
    }

    protected static function runDomainAction(string $verb, mixed ...$arguments): mixed
    {
        $class = match ($verb) {
            'provision' => static::provisionActionClass(),
            'revise' => static::reviseActionClass(),
            'deprovision' => static::deprovisionActionClass(),
        };

        if (method_exists($class, 'handle')) {
            return Container::getInstance()->make($class)->handle(...$arguments);
        }

        // Keep existing run-only actions working during migration.
        if (is_callable([$class, 'run'])) {
            return $class::run(...$arguments);
        }

        throw new RuntimeException(sprintf(
            'Missing %s action [%s] for %s.',
            $verb,
            $class,
            static::class,
        ));
    }
}
