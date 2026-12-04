<?php

namespace BeegoodIT\FilamentI18n\Tests\Feature;

use BeegoodIT\FilamentI18n\Models\Concerns\HasI18nPreferences;
use BeegoodIT\FilamentI18n\Tests\TestCase;
use Filament\Schemas\Schema;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\App;

/**
 * @property string|null $time_format
 */
class FormatUser extends Authenticatable
{
    use HasI18nPreferences;

    protected $table = 'users';

    protected $guarded = [];
}

class DisplayFormatTest extends TestCase
{
    private function table(): Table
    {
        return Table::make($this->createStub(HasTable::class));
    }

    public function test_tables_and_infolists_show_dates_in_the_order_of_the_language(): void
    {
        App::setLocale('de');

        $this->assertSame('d.m.Y', $this->table()->getDefaultDateDisplayFormat());
        $this->assertSame('d.m.Y H:i:s', $this->table()->getDefaultDateTimeDisplayFormat());
        $this->assertSame('d.m.Y', Schema::make()->getDefaultDateDisplayFormat());

        App::setLocale('en');

        $this->assertSame('M j, Y', $this->table()->getDefaultDateDisplayFormat());
    }

    public function test_times_follow_the_users_12_hour_choice(): void
    {
        $user = new FormatUser;
        $user->time_format = '12h';
        $this->actingAs($user);

        $this->assertSame('g:i:s A', $this->table()->getDefaultTimeDisplayFormat());
        $this->assertSame('g:i:s A', Schema::make()->getDefaultTimeDisplayFormat());
    }
}
