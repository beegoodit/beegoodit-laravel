<?php

declare(strict_types=1);

namespace BeegoodIT\EloquentUserstamps\Tests\Unit;

use BeegoodIT\EloquentUserstamps\Schema\UserstampColumns;
use BeegoodIT\EloquentUserstamps\Tests\Fixtures\UuidUser;
use BeegoodIT\EloquentUserstamps\Tests\TestCase;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class UserstampColumnsTest extends TestCase
{
    private const NUMBER_TYPES = ['integer', 'bigint', 'int'];

    private const TEXT_TYPES = ['uuid', 'ulid', 'string', 'guid', 'varchar', 'char'];

    protected function setUp(): void
    {
        parent::setUp();

        Schema::enableForeignKeyConstraints();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notes');
        Schema::dropIfExists('accounts');

        parent::tearDown();
    }

    #[Test]
    public function the_columns_are_numbers_for_a_host_with_number_users(): void
    {
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps();
        });

        $this->assertStampTypes('notes', self::NUMBER_TYPES);
    }

    #[Test]
    public function the_columns_are_uuids_for_a_host_with_uuid_users(): void
    {
        $this->hostHasUuidUsers();

        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps();
        });

        $this->assertStampTypes('notes', self::TEXT_TYPES);
    }

    /**
     * @param  list<string>  $types
     */
    #[Test]
    #[DataProvider('forcedTypes')]
    public function a_named_variant_forces_the_type_whatever_the_host_has(string $call, bool $uuidHost, array $types): void
    {
        if ($uuidHost) {
            $this->hostHasUuidUsers();
        }

        Schema::create('notes', function (Blueprint $table) use ($call): void {
            $table->id();
            $table->{$call}();
        });

        $this->assertStampTypes('notes', $types);
    }

    /**
     * @return array<string, array{string, bool, list<string>}>
     */
    public static function forcedTypes(): array
    {
        return [
            'numbers on a uuid host' => ['numericUserstamps', true, self::NUMBER_TYPES],
            'uuids on a number host' => ['uuidUserstamps', false, self::TEXT_TYPES],
            'ulids on a number host' => ['ulidUserstamps', false, self::TEXT_TYPES],
        ];
    }

    #[Test]
    public function without_a_foreign_key_a_stamp_may_name_a_deleted_user(): void
    {
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps();
        });
        $user = $this->stampedNoteBy($this->numberUser());

        $user->delete();

        $this->assertSame($user->getKey(), DB::table('notes')->value('created_by_id'));
    }

    #[Test]
    public function constrained_refuses_deleting_a_user_a_stamp_names(): void
    {
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps()->constrained();
        });
        $user = $this->stampedNoteBy($this->numberUser());

        $this->expectException(QueryException::class);

        $user->delete();
    }

    #[Test]
    public function constrained_with_null_on_delete_empties_the_stamps(): void
    {
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps()->constrained()->nullOnDelete();
        });
        $user = $this->stampedNoteBy($this->numberUser());

        $user->delete();

        $this->assertNull(DB::table('notes')->value('created_by_id'));
        $this->assertNull(DB::table('notes')->value('updated_by_id'));
    }

    #[Test]
    public function constrained_points_at_the_table_of_the_hosts_user_model(): void
    {
        $this->hostHasUuidUsers();

        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps()->constrained();
        });

        $tables = array_column(Schema::getForeignKeys('notes'), 'foreign_table');

        $this->assertSame(['members', 'members'], $tables);
    }

    #[Test]
    public function the_columns_are_dropped_again(): void
    {
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps()->constrained();
        });

        Schema::table('notes', function (Blueprint $table): void {
            $table->dropUserstamps();
        });

        $this->assertFalse(Schema::hasColumn('notes', 'created_by_id'));
        $this->assertFalse(Schema::hasColumn('notes', 'updated_by_id'));
    }

    #[Test]
    public function constrained_takes_another_table_without_asking_for_the_user_model(): void
    {
        config(['auth.providers.users.model' => null]);
        Schema::create('accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
        });

        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->uuidUserstamps()->constrained('accounts', 'id');
        });

        $this->assertSame(['accounts', 'accounts'], array_column(Schema::getForeignKeys('notes'), 'foreign_table'));
    }

    #[Test]
    public function the_columns_are_dropped_on_the_tables_own_connection(): void
    {
        config(['database.connections.other' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        $other = Schema::connection('other');
        $other->create('users', function (Blueprint $table): void {
            $table->id();
        });
        $other->create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps()->constrained();
        });

        $other->table('notes', function (Blueprint $table): void {
            $table->dropUserstamps();
        });

        $this->assertFalse($other->hasColumn('notes', 'created_by_id'));
    }

    #[Test]
    public function the_foreign_keys_take_the_names_they_are_given(): void
    {
        $table = new Blueprint(DB::connection(), 'notes');

        $table->userstamps()->constrained(indexNames: ['notes_created_fk', 'notes_updated_fk']);

        $names = collect($table->getCommands())->where('name', 'foreign')->pluck('index')->all();

        $this->assertSame(['notes_created_fk', 'notes_updated_fk'], $names);
    }

    #[Test]
    public function a_stamps_foreign_key_is_dropped_by_its_name_where_the_database_names_it(): void
    {
        $postgres = [
            ['name' => 'notes_created_by_id_foreign', 'columns' => ['created_by_id']],
            ['name' => 'notes_updated_fk', 'columns' => ['updated_by_id']],
            ['name' => 'notes_team_id_foreign', 'columns' => ['team_id']],
            ['name' => 'notes_pair_foreign', 'columns' => ['created_by_id', 'team_id']],
        ];
        $sqlite = [
            ['name' => null, 'columns' => ['created_by_id']],
            ['name' => null, 'columns' => ['team_id']],
        ];

        $this->assertSame(['notes_created_by_id_foreign', 'notes_updated_fk'], UserstampColumns::foreignKeysToDrop($postgres));
        $this->assertSame([['created_by_id']], UserstampColumns::foreignKeysToDrop($sqlite));
    }

    #[Test]
    public function the_columns_need_the_hosts_user_model(): void
    {
        config(['auth.providers.users.model' => null]);

        $this->expectException(InvalidArgumentException::class);

        Schema::create('notes', function (Blueprint $table): void {
            $table->userstamps();
        });
    }

    private function hostHasUuidUsers(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->timestamps();
        });

        config(['auth.providers.users.model' => UuidUser::class]);
    }

    private function numberUser(): User
    {
        $user = new User;
        $user->forceFill(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'secret'])->save();

        return $user;
    }

    private function stampedNoteBy(User $user): User
    {
        DB::table('notes')->insert(['created_by_id' => $user->getKey(), 'updated_by_id' => $user->getKey()]);

        return $user;
    }

    /**
     * @param  list<string>  $types
     */
    private function assertStampTypes(string $table, array $types): void
    {
        foreach (['created_by_id', 'updated_by_id'] as $column) {
            $this->assertContains(Schema::getColumnType($table, $column), $types, $column);
        }
    }
}
