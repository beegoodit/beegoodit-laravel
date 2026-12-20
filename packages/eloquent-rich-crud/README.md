# Eloquent Rich CRUD

Use `BeegoodIT\EloquentRichCrud\Provisionable` on a model whose writes need domain actions.
Each write is guarded independently. All three guards default to enabled. Ordinary models can keep using Eloquent directly.

## Installation

```bash
composer require beegoodit/eloquent-rich-crud
```

No migrations, service provider or Laravel Actions dependency are required.

## Usage

```php
namespace App\Models;

use BeegoodIT\EloquentRichCrud\Provisionable;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use Provisionable;

    protected $fillable = ['name'];
}
```

| Call | Action in App\Actions | Write inside the action |
| --- | --- | --- |
| `Project::provision($attributes)` | `ProvisionProject` | `$project->createAllowed()` on a new instance |
| `$project->revise($attributes)` | `ReviseProject` | `$project->updateAllowed($attributes)` |
| `$project->deprovision()` | `DeprovisionProject` | `$project->deleteAllowed()` |

For example, the revision action receives the current instance followed by the arguments passed to `revise()`.

```php
namespace App\Actions;

use App\Models\Project;
use RuntimeException;

class ReviseProject
{
    public function handle(Project $project, array $attributes): void
    {
        if (! $project->updateAllowed($attributes)) {
            throw new RuntimeException('The project update was refused.');
        }
    }
}
```

`revise()` returns the same instance for chaining. Throw from the action to signal failure.
`provision()` and `deprovision()` still return their action results.

`updateAllowed()` applies Eloquent mass assignment and saves all dirty attributes. It returns
false for an unsaved model or a cancelled save. A cancelled or throwing save discards pending
attribute changes, including earlier edits. Use a transaction in the action for multi-row changes.
All three allowed methods clear their permission flag on exit, including when a write throws.

## Configure guards per model

Override any combination of these protected static methods. Each returns `true` by default.

| Method | Event | Exception when guarded |
| --- | --- | --- |
| `guardsCreates()` | `creating` | `MustUseProvision` |
| `guardsUpdates()` | `updating` | `MustUseRevise` |
| `guardsDeletes()` | `deleting` | `MustUseDeprovision` |

For example, Laravel and Fortify save authentication fields directly on the user.
To permit those updates while keeping creation and deletion guarded, add this method to the user model.

```php
protected static function guardsUpdates(): bool
{
    return false;
}
```

This permits **all** direct updates on this model, including edits from application code.
It does not restrict writes to particular fields or callers. Eloquent still fires its normal events.
The three domain methods always dispatch their actions, even when all guards are disabled.

## Action resolution

1. Override `provisionActionClass()`, `reviseActionClass()` or `deprovisionActionClass()` on the model to return an explicit class name.
2. By default, a model in a namespace ending in `\Models` looks in the sibling `\Actions` namespace first.
3. Otherwise the trait looks beside the model, preserving the original convention.

The container resolves actions with a public `handle()` method and injects constructor dependencies.
Legacy actions with only a static `run()` still work. Missing actions throw instead of writing directly.

## Upgrading existing models

**Breaking change** — the Eloquent `updating` event is now guarded by default.
Direct `update()` and dirty `save()` calls throw `MustUseRevise`. The create and delete guards
continue to throw `MustUseProvision` and `MustUseDeprovision`.

- Audit forms, authentication, imports, jobs and tests for direct writes, including `forceFill(...)->save()`. Override `guardsUpdates()` to return `false` on models that require direct updates.
- For guarded updates, add a revision action and replace direct writes with `revise()`. Keep allowed methods inside trusted actions. For factories that need a bare insert, set `$model->allowEloquentCreate = true` in `afterMaking`.
- Check for duplicate action names across namespaces and classes implementing both `handle()` and `run()`. Pin the class explicitly if necessary.
- Query-builder updates, raw SQL and writes with events suppressed bypass these guards. Route bulk operations through domain actions when the same rules must apply.
