<?php

namespace BeegoodIT\FilamentUserAvatar\Tests\Unit;

use BeegoodIT\FilamentUserAvatar\Models\Concerns\HasAvatar;
use BeegoodIT\FilamentUserAvatar\Tests\TestCase;
use BeegoodIT\LaravelInitialsAvatar\InitialsAvatar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HasAvatarPhpUnitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('s3');
    }

    public function test_a_user_without_avatar_gets_initials_drawn_by_the_app(): void
    {
        $user = new class extends Model
        {
            use HasAvatar;

            protected $guarded = [];
        };
        $user->forceFill(['name' => 'Jane Miller']);

        $url = $user->getFilamentAvatarUrl();

        $this->assertSame(InitialsAvatar::for('Jane Miller')->dataUri(), $url);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', (string) $url);
        $this->assertSame('JM', $user->initials());
    }
}
