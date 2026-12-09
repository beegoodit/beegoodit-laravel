<?php

declare(strict_types=1);

namespace BeegoodIT\EloquentUserstamps\Tests\Unit;

use BeegoodIT\EloquentUserstamps\Tests\TestCase;
use BeegoodIT\EloquentUserstamps\Userstamps;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class ForgetUserstampsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::enableForeignKeyConstraints();
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->userstamps()->constrained();
        });
        Schema::create('letters', function (Blueprint $table): void {
            $table->id();
            $table->userstamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notes');
        Schema::dropIfExists('letters');
        Schema::dropIfExists('codes');

        parent::tearDown();
    }

    #[Test]
    public function it_empties_the_users_stamps_in_every_stamped_table_and_leaves_other_users_stamps(): void
    {
        $leaving = $this->user('ada@example.com');
        $staying = $this->user('bob@example.com');
        DB::table('notes')->insert(['created_by_id' => $leaving->getKey(), 'updated_by_id' => $staying->getKey()]);
        DB::table('letters')->insert(['created_by_id' => $staying->getKey(), 'updated_by_id' => $leaving->getKey()]);

        $emptied = Userstamps::forget($leaving);

        $this->assertSame(2, $emptied);
        $this->assertSame([null, $staying->getKey()], array_values((array) DB::table('notes')->first(['created_by_id', 'updated_by_id'])));
        $this->assertSame([$staying->getKey(), null], array_values((array) DB::table('letters')->first(['created_by_id', 'updated_by_id'])));
    }

    #[Test]
    public function a_user_with_constrained_stamps_is_deleted_once_they_are_forgotten(): void
    {
        $user = $this->user('ada@example.com');
        DB::table('notes')->insert(['created_by_id' => $user->getKey(), 'updated_by_id' => $user->getKey()]);

        Userstamps::forget($user);
        $user->delete();

        $this->assertSame(0, DB::table('users')->count());
    }

    #[Test]
    public function a_stamp_column_of_another_type_than_the_users_key_is_left_alone(): void
    {
        $user = $this->user('ada@example.com');
        Schema::create('codes', function (Blueprint $table): void {
            $table->id();
            $table->uuidUserstamps();
        });
        DB::table('codes')->insert(['created_by_id' => (string) $user->getKey()]);

        $this->assertSame(0, Userstamps::forget($user));
        $this->assertSame((string) $user->getKey(), DB::table('codes')->value('created_by_id'));
    }

    private function user(string $email): User
    {
        $user = new User;
        $user->forceFill(['name' => 'A user', 'email' => $email, 'password' => 'secret'])->save();

        return $user;
    }
}
