<?php

namespace BeegoodIT\FilamentTenancy\Tests\Unit;

use BeegoodIT\FilamentI18n\FilamentI18nServiceProvider;
use BeegoodIT\FilamentTenancy\Filament\Schemas\BrandingSchema;
use BeegoodIT\FilamentTenancy\FilamentTenancyServiceProvider;
use BeegoodIT\FilamentTenancy\Models\Concerns\HasBranding;
use BeegoodIT\FilamentTenancy\Support\TeamTable;
use BeegoodIT\FilamentTenancy\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class TeamDescriptionPhpUnitTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return array_merge(parent::getPackageProviders($app), [
            FilamentI18nServiceProvider::class,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        TeamTable::forgetColumns();
        config(['filament-tenancy.team_model' => DescribedTeam::class]);
    }

    public function test_migration_adds_the_description_to_the_table_of_the_configured_team_model(): void
    {
        $this->createClubsTable();

        $this->descriptionMigration()->up();

        $this->assertTrue(Schema::hasColumn('clubs', 'description'));
    }

    public function test_rolling_the_migration_back_removes_only_the_description(): void
    {
        $this->createClubsTable();
        $this->descriptionMigration()->up();

        $this->descriptionMigration()->down();

        $this->assertFalse(Schema::hasColumn('clubs', 'description'));
        $this->assertTrue(Schema::hasColumn('clubs', 'name'));
    }

    public function test_no_migration_runs_by_itself_because_the_app_owns_the_team_table(): void
    {
        $packagePaths = array_filter(
            app('migrator')->paths(),
            fn (string $path): bool => str_contains((string) realpath($path), 'filament-tenancy'),
        );

        $this->assertSame([], $packagePaths);
    }

    public function test_the_migration_is_published_on_its_own(): void
    {
        $published = ServiceProvider::pathsToPublish(FilamentTenancyServiceProvider::class, 'tenancy-description-migration');

        $this->assertCount(1, $published);
        $this->assertFileExists((string) array_key_first($published));
        $this->assertStringEndsWith('_add_description_to_teams_table.php', (string) reset($published));

        // The create template already has the column: publishing both would add it twice.
        $this->assertArrayNotHasKey(
            (string) array_key_first($published),
            ServiceProvider::pathsToPublish(FilamentTenancyServiceProvider::class, 'tenancy-migrations'),
        );
    }

    public function test_a_team_model_with_the_branding_helper_saves_and_reads_the_description(): void
    {
        $this->createClubsTable(withDescription: true);

        $team = DescribedTeam::query()->create([
            'name' => 'Club',
            'description' => ['en' => '<p>Table football <strong>club</strong>.</p><p>Members &amp; tournaments.</p>', 'de' => ''],
        ]);

        $fresh = $team->fresh();

        $this->assertSame('Table football club. Members & tournaments.', $fresh->getDescriptionText('en'));
        $this->assertSame('Table football club. Members & tournaments.', $fresh->getDescriptionText('de'), 'falls back when the locale has no text');
        $this->assertSame('Club', $fresh->name, 'other fillable fields still save');
    }

    public function test_an_unguarded_team_model_keeps_accepting_all_its_columns(): void
    {
        $this->createClubsTable(withDescription: true);

        $team = UnguardedDescribedTeam::query()->create(['name' => 'Open', 'description' => ['en' => 'Text']]);

        $this->assertSame('Open', $team->fresh()->name);
        $this->assertSame('Text', $team->fresh()->getDescriptionText('en'));
    }

    public function test_description_is_null_without_text(): void
    {
        $this->assertNull((new DescribedTeam)->getDescriptionText());
        $this->assertNull((new DescribedTeam(['description' => ['en' => '<p> </p>']]))->getDescriptionText());
    }

    public function test_the_form_has_no_description_section_until_the_column_exists(): void
    {
        config(['filament-i18n.available_locales' => ['en', 'de']]);
        $this->createClubsTable();

        $this->assertCount(2, BrandingSchema::getBaseSchema(DescribedTeam::class));

        $this->descriptionMigration()->up();
        TeamTable::forgetColumns();

        $this->assertCount(3, BrandingSchema::getBaseSchema(DescribedTeam::class));
    }

    private function createClubsTable(bool $withDescription = false): void
    {
        Schema::create('clubs', function (Blueprint $table) use ($withDescription): void {
            $table->id();
            $table->string('name');

            if ($withDescription) {
                $table->json('description')->nullable();
            }

            $table->timestamps();
        });
    }

    private function descriptionMigration(): object
    {
        return require __DIR__.'/../../database/migrations/add_description_to_teams_table.php.stub';
    }
}

class DescribedTeam extends Model
{
    use HasBranding;

    protected $table = 'clubs';

    protected $fillable = ['name'];
}

class UnguardedDescribedTeam extends Model
{
    use HasBranding;

    protected $table = 'clubs';

    protected $guarded = [];
}
