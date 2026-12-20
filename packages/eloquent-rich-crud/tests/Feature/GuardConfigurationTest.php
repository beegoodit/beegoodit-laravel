<?php

use BeegoodIT\EloquentRichCrud\MustUseDeprovision;
use BeegoodIT\EloquentRichCrud\MustUseProvision;
use BeegoodIT\EloquentRichCrud\MustUseRevise;
use BeegoodIT\EloquentRichCrud\Tests\Fixtures\Models\Project;
use BeegoodIT\EloquentRichCrud\Tests\TestCase;

uses(TestCase::class);

it('enforces only the selected guards', function (bool $create, bool $update, bool $delete) {
    config(['guards' => compact('create', 'update', 'delete')]);

    $project = new ConfigurableProject(['name' => 'Original']);
    if ($create) {
        expect(fn () => $project->save())->toThrow(MustUseProvision::class);
        $project->createAllowed();
    } else {
        expect($project->save())->toBeTrue();
    }

    if ($update) {
        expect(fn () => $project->update(['name' => 'Changed']))->toThrow(MustUseRevise::class);
        $project->refresh();
    } else {
        expect($project->update(['name' => 'Changed']))->toBeTrue();
        $project->forceFill(['name' => 'Saved'])->save();
    }

    expect($project->fresh()->name)->toBe($update ? 'Original' : 'Saved');

    if ($delete) {
        expect(fn () => $project->delete())->toThrow(MustUseDeprovision::class);
    } else {
        expect($project->delete())->toBeTrue();
    }

    expect(ConfigurableProject::query()->exists())->toBe($delete);
})->with([
    'all' => [true, true, true],
    'create and update' => [true, true, false],
    'create and delete' => [true, false, true],
    'update and delete' => [false, true, true],
    'create only' => [true, false, false],
    'update only' => [false, true, false],
    'delete only' => [false, false, true],
    'none' => [false, false, false],
]);

it('still dispatches all three actions with every guard disabled', function () {
    config(['guards' => ['create' => false, 'update' => false, 'delete' => false]]);
    $project = ConfigurableProject::provision('First');

    expect($project->name)->toBe('Created First');
    $project->revise('Second');
    expect($project->fresh()->name)->toBe('Revised Second');
    expect($project->deprovision())->toBeTrue()
        ->and(ConfigurableProject::count())->toBe(0);
});

class ConfigurableProject extends Project
{
    protected static function guardsCreates(): bool
    {
        return config('guards.create');
    }

    protected static function guardsUpdates(): bool
    {
        return config('guards.update');
    }

    protected static function guardsDeletes(): bool
    {
        return config('guards.delete');
    }
}

class ProvisionConfigurableProject
{
    public function handle(string $name): ConfigurableProject
    {
        $project = new ConfigurableProject(['name' => 'Created '.$name]);
        $project->createAllowed();

        return $project;
    }
}

class ReviseConfigurableProject
{
    public function handle(ConfigurableProject $project, string $name): void
    {
        $project->updateAllowed(['name' => 'Revised '.$name]);
    }
}

class DeprovisionConfigurableProject
{
    public function handle(ConfigurableProject $project): bool
    {
        return $project->deleteAllowed();
    }
}
