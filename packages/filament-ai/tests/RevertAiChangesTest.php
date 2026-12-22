<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Audit\AuditColumns;
use BeegoodIT\FilamentAi\Audit\AuditedValues;
use BeegoodIT\FilamentAi\Audit\RevertAiChanges;
use BeegoodIT\FilamentAi\Audit\RevertResult;
use BeegoodIT\FilamentAi\Tests\Support\AllowEveryRevert;
use BeegoodIT\FilamentAi\Tests\Support\StubAudit;
use BeegoodIT\FilamentAi\Tests\Support\StubNote;
use BeegoodIT\FilamentAi\Tests\Support\StubNoteInUse;
use BeegoodIT\FilamentAi\Tests\Support\StubNoteIsBack;
use BeegoodIT\FilamentAi\Tests\Support\StubNoteRules;
use BeegoodIT\LaravelRichCrud\HasRichCrud;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class RevertAiChangesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'audit.implementation' => StubAudit::class,
            'filament-ai.audit.authorize_revert' => AllowEveryRevert::class,
            'filament-ai.audit.created_record_in_use' => StubNoteInUse::class,
        ]);

        Schema::create('audits', function (Blueprint $table): void {
            $table->id();
            $table->string('event');
            $table->string('auditable_type');
            $table->string('auditable_id');
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->timestamps();
            AuditColumns::add($table);
        });
        Schema::create('stub_notes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('title')->nullable();
            $table->text('tags')->nullable();
            $table->timestamps();
        });
    }

    #[Test]
    public function a_vetoed_delete_leaves_the_audit_pending(): void
    {
        $note = StubNote::query()->create(['title' => 'Keep']);
        $this->audit($note, 'created', [], ['title' => 'Keep']);
        StubNote::deleting(static fn (): bool => false);

        $this->assertSame([RevertResult::FAILED => 1], $this->revertAll()->skippedByReason());
        $this->assertNotNull($note->fresh());
        $this->assertNull(StubAudit::query()->firstOrFail()->getAttribute(AuditColumns::REVERTED_AT));
    }

    #[Test]
    public function a_vetoed_audit_marker_rolls_back_the_record_change(): void
    {
        $note = StubNote::query()->create(['title' => 'New']);
        $this->audit($note, 'updated', ['title' => 'Old'], ['title' => 'New']);
        StubAudit::updating(static fn (): bool => false);

        $this->assertSame([RevertResult::FAILED => 1], $this->revertAll()->skippedByReason());
        $this->assertSame('New', $note->refresh()->title);
    }

    #[Test]
    public function rich_records_are_restored_updated_and_deleted_without_domain_actions(): void
    {
        if (! trait_exists(HasRichCrud::class)) {
            $this->markTestSkipped('Requires beegoodit/laravel-rich-crud.');
        }

        $note = new Support\GuardedNote(['title' => 'New']);
        $this->assertTrue($note->pure()->save());
        $values = $note->getAttributes();
        $this->assertTrue($note->pure()->delete());
        $this->audit($note, 'deleted', $values, []);
        $this->assertSame(1, $this->revertAll()->reverted);
        $this->assertSame('New', StubNote::query()->findOrFail($values['id'])->title);

        $this->audit($note, 'updated', ['title' => 'Old'], ['title' => 'New']);
        $this->assertSame(1, $this->revertAll()->reverted);
        $this->assertSame('Old', StubNote::query()->findOrFail($values['id'])->title);

        $this->audit($note, 'created', [], ['title' => 'Old']);
        $this->assertSame(1, $this->revertAll()->reverted);
        $this->assertSame(0, StubNote::query()->count());
    }

    public static function guardedReversals(): array
    {
        return [
            'undo creation' => ['created', 'deleting'],
            'undo update' => ['updated', 'updating'],
            'undo deletion' => ['deleted', 'creating'],
        ];
    }

    #[Test]
    #[DataProvider('guardedReversals')]
    public function a_vetoed_guarded_reversal_can_be_retried(string $event, string $hook): void
    {
        if (! trait_exists(HasRichCrud::class)) {
            $this->markTestSkipped('Requires beegoodit/laravel-rich-crud.');
        }

        $note = new Support\GuardedNote(['title' => 'New']);
        $this->assertTrue($note->pure()->save());
        $values = $note->getAttributes();
        if ($event === 'deleted') {
            $this->assertTrue($note->pure()->delete());
        }
        $old = match ($event) {
            'created' => [],
            'updated' => ['title' => 'Old'],
            'deleted' => $values,
        };
        $this->audit($note, $event, $old, $event === 'deleted' ? [] : ['title' => 'New']);

        $allow = false;
        Support\GuardedNote::$hook(static function () use (&$allow): bool {
            return $allow;
        });

        $this->assertSame([RevertResult::FAILED => 1], $this->revertAll()->skippedByReason());
        $this->assertNull(StubAudit::query()->sole()->getAttribute(AuditColumns::REVERTED_AT));
        $this->assertSame($event === 'deleted' ? null : 'New', StubNote::query()->find($values['id'])?->title);

        $allow = true;
        $this->assertSame(1, $this->revertAll()->reverted);
        $this->assertNotNull(StubAudit::query()->sole()->getAttribute(AuditColumns::REVERTED_AT));
        $expected = match ($event) {
            'created' => null,
            'updated' => 'Old',
            'deleted' => 'New',
        };
        $this->assertSame($expected, StubNote::query()->find($values['id'])?->title);
    }

    #[Test]
    public function a_created_record_in_use_keeps_the_ais_later_changes_too(): void
    {
        $note = StubNote::query()->create(['title' => 'Renamed']);
        $this->audit($note, 'created', [], ['title' => 'First']);
        $this->audit($note, 'updated', ['title' => 'First'], ['title' => 'Renamed']);
        StubNote::query()->create(['parent_id' => $note->id, 'title' => 'By a person']);

        $result = $this->revertAll();

        $this->assertSame(0, $result->reverted);
        $this->assertSame([RevertResult::IN_USE => 2], $result->skippedByReason());
        $this->assertSame('Renamed', $note->refresh()->title);
    }

    #[Test]
    public function a_record_that_stays_keeps_the_created_record_above_it(): void
    {
        $top = StubNote::query()->create(['title' => 'Top']);
        $this->audit($top, 'created', [], ['title' => 'Top']);
        $middle = StubNote::query()->create(['title' => 'Middle', 'parent_id' => $top->id]);
        $this->audit($middle, 'created', [], ['title' => 'Middle']);
        StubNote::query()->create(['parent_id' => $middle->id, 'title' => 'By a person']);

        $this->assertSame([RevertResult::IN_USE => 2], $this->revertAll()->skippedByReason());
        $this->assertSame(3, StubNote::query()->count());
    }

    #[Test]
    public function records_the_ai_created_on_each_other_go_together(): void
    {
        $top = StubNote::query()->create(['title' => 'Top']);
        $this->audit($top, 'created', [], ['title' => 'Top']);
        $child = StubNote::query()->create(['title' => 'Child', 'parent_id' => $top->id]);
        $this->audit($child, 'created', [], ['title' => 'Child']);

        $this->assertSame(2, $this->revertAll()->reverted);
        $this->assertSame(0, StubNote::query()->count());
    }

    #[Test]
    public function a_value_goes_back_as_it_was_stored(): void
    {
        $changed = StubNote::query()->create(['title' => 'After', 'tags' => ['new']]);
        $this->audit($changed, 'updated', ['title' => '123', 'tags' => '["old"]'], ['title' => 'After', 'tags' => '["new"]']);
        $deleted = StubNote::query()->create(['title' => 'Gone', 'tags' => ['kept']]);
        $values = $deleted->getAttributes();
        $deleted->delete();
        $this->audit($deleted, 'deleted', $values, []);

        $this->assertSame(2, $this->revertAll()->reverted);
        $this->assertSame(['123', ['old']], [$changed->refresh()->title, $changed->tags]);
        $this->assertSame(['kept'], StubNote::query()->findOrFail($deleted->id)->tags);
    }

    #[Test]
    public function a_record_whose_old_values_no_longer_fit_keeps_all_changes(): void
    {
        config(['filament-ai.audit.old_values_fit' => StubNoteRules::class]);
        $note = StubNote::query()->create(['title' => 'Last']);
        $this->audit($note, 'updated', ['title' => StubNoteRules::GONE], ['title' => 'Next']);
        $this->audit($note, 'updated', ['title' => 'Next'], ['title' => 'Last']);

        $this->assertSame([RevertResult::NO_LONGER_FITS => 2], $this->revertAll()->skippedByReason());
        $this->assertSame('Last', $note->refresh()->title);
    }

    #[Test]
    public function only_where_the_record_ends_up_has_to_fit(): void
    {
        config(['filament-ai.audit.old_values_fit' => StubNoteRules::class]);
        $note = StubNote::query()->create(['title' => 'Last']);
        $this->audit($note, 'updated', ['title' => 'First'], ['title' => StubNoteRules::GONE]);
        $this->audit($note, 'updated', ['title' => StubNoteRules::GONE], ['title' => 'Last']);

        $this->assertSame(2, $this->revertAll()->reverted);
        $this->assertSame('First', $note->refresh()->title);
    }

    #[Test]
    public function a_deleted_record_that_is_back_already_is_not_created_twice(): void
    {
        config(['filament-ai.audit.deleted_record_is_back' => StubNoteIsBack::class]);
        $note = StubNote::query()->create(['title' => 'Link']);
        $values = $note->getAttributes();
        $note->delete();
        $this->audit($note, 'deleted', $values, []);
        StubNote::query()->create(['title' => 'Link']);

        $this->assertSame(1, $this->revertAll()->reverted);
        $this->assertSame(1, StubNote::query()->count());
        $this->assertSame(0, $this->revertAll()->reverted);
    }

    #[Test]
    public function the_audit_still_knows_the_last_name_of_a_deleted_record(): void
    {
        $note = StubNote::query()->create(['title' => 'New']);
        $this->audit($note, 'created', [], ['title' => 'Old']);
        $this->audit($note, 'updated', ['title' => 'Old'], ['title' => 'New']);
        $this->audit($note, 'updated', ['tags' => null], ['tags' => '[]']);

        $this->assertSame('New', AuditedValues::of(StubNote::class, (string) $note->id, 'title'));
        $this->assertNull(AuditedValues::of(StubNote::class, 'unknown', 'title'));
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function audit(StubNote $note, string $event, array $old, array $new): void
    {
        StubAudit::query()->create([
            'event' => $event,
            'auditable_type' => $note::class,
            'auditable_id' => (string) $note->id,
            'old_values' => $old,
            'new_values' => $new,
            AuditColumns::SOURCE => 'chat',
        ]);
    }

    private function revertAll(): RevertResult
    {
        return app(RevertAiChanges::class)->handle(StubAudit::query(), auth()->user() ?? $this->actingAsUser());
    }
}
