<?php

use BeegoodIT\EloquentRichCrud\MustUseRevise;
use BeegoodIT\EloquentRichCrud\Tests\Fixtures\Models\Project;
use BeegoodIT\EloquentRichCrud\Tests\TestCase;

uses(TestCase::class);

it('blocks direct updates and dirty saves without changing the row', function () {
    $project = new Project(['name' => 'Original']);
    $project->createAllowed();

    expect(fn () => $project->update(['name' => 'Blocked']))
        ->toThrow(MustUseRevise::class, 'Call Project->revise() instead of update() for Project.');

    $project->name = 'Still blocked';
    expect(fn () => $project->save())->toThrow(MustUseRevise::class)
        ->and($project->fresh()->name)->toBe('Original');
});

it('discovers the sibling action, injects dependencies and returns the same guarded instance', function () {
    config(['project.prefix' => 'New ']);
    $project = new Project(['name' => 'Original']);
    $project->createAllowed();

    expect($project->revise(name: 'project'))->toBe($project)
        ->and($project->fresh()->name)->toBe('New project')
        ->and($project->allowEloquentCreate)->toBeFalse()
        ->and($project->allowEloquentUpdate)->toBeFalse()
        ->and(fn () => $project->update(['name' => 'Blocked']))->toThrow(MustUseRevise::class);

    $project->deleteAllowed();
    expect($project->allowEloquentDelete)->toBeFalse();
});

it('honours the explicit action override and forwards extra arguments', function () {
    $project = new CustomProject(['name' => 'Original']);
    $project->createAllowed();
    $project->revise('Custom', ' name');

    expect($project->fresh()->name)->toBe('Custom name');
});

it('does not insert an unsaved model via updateAllowed', function () {
    expect((new Project)->updateAllowed(['name' => 'Unexpected']))->toBeFalse()
        ->and(Project::count())->toBe(0);
});

it('clears rejected attributes and restores the guard after an exception', function () {
    $project = new Project(['name' => 'Original']);
    $project->createAllowed();
    Project::updating(fn () => throw new DomainException('Rejected'));

    expect(fn () => $project->revise('Invalid'))->toThrow(DomainException::class, 'Rejected')
        ->and($project->name)->toBe('Original')
        ->and($project->isDirty())->toBeFalse()
        ->and(fn () => $project->update(['name' => 'Blocked']))->toThrow(MustUseRevise::class);
});

it('restores the guard and original attributes when an observer cancels an update', function () {
    $project = new Project(['name' => 'Original']);
    $project->createAllowed();
    Project::updating(fn () => false);

    expect($project->updateAllowed(['name' => 'Cancelled']))->toBeFalse()
        ->and($project->name)->toBe('Original')
        ->and($project->allowEloquentUpdate)->toBeFalse();
});

it('restores the create and delete guards when observers throw', function () {
    $project = new Project(['name' => 'Original']);
    $project->createAllowed();
    $new = new Project;
    Project::creating(fn () => throw new DomainException);
    Project::deleting(fn () => throw new DomainException);

    expect(fn () => $new->createAllowed())->toThrow(DomainException::class)
        ->and($new->allowEloquentCreate)->toBeFalse()
        ->and(fn () => $project->deleteAllowed())->toThrow(DomainException::class)
        ->and($project->allowEloquentDelete)->toBeFalse();
});

class CustomProject extends Project
{
    protected static function reviseActionClass(): string
    {
        return RenameProject::class;
    }
}

class RenameProject
{
    public function handle(Project $project, string $name, string $suffix): void
    {
        $project->updateAllowed(['name' => $name.$suffix]);
    }
}
