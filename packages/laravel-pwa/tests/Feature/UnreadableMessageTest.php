<?php

namespace BeegoodIT\LaravelPwa\Tests\Feature;

use BeegoodIT\LaravelPwa\Messages\WebPushMessage;
use BeegoodIT\LaravelPwa\Models\Notifications\Message;
use BeegoodIT\LaravelPwa\Notifications\Jobs\SendMessageJob;
use BeegoodIT\LaravelPwa\Services\PushNotificationService;
use BeegoodIT\LaravelPwa\Settings\NotificationSettings;
use BeegoodIT\LaravelPwa\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Spatie\ModelStates\HasStates;

/**
 * Needs spatie/laravel-model-states and spatie/laravel-settings, which the monorepo root does not
 * install: run these tests from inside the package.
 */
class UnreadableMessageTest extends TestCase
{
    protected function setUp(): void
    {
        if (! trait_exists(HasStates::class)) {
            $this->markTestSkipped('Needs spatie/laravel-model-states: run from inside the package.');
        }

        parent::setUp();

        (require __DIR__.'/../../database/migrations/create_push_subscriptions_table.php.stub')->up();
        (require __DIR__.'/../../database/migrations/update_pwa_tables.php.stub')->up();
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:']);
    }

    public function test_a_message_whose_notification_class_was_removed_shows_a_placeholder(): void
    {
        $content = $this->message('O:34:"App\Notifications\RemovedLongSince":0:{}')->resolveContent();

        $this->assertSame('Error resolving content', $content->title);
        $this->assertStringContainsString('App\Notifications\RemovedLongSince', $content->body);
    }

    public function test_a_message_whose_notification_raises_a_php_error_shows_a_placeholder(): void
    {
        $content = $this->message(serialize(new NotificationWithPhpError))->resolveContent();

        $this->assertSame('Error resolving content', $content->title);
    }

    public function test_an_unreadable_message_is_marked_as_failed_and_not_sent(): void
    {
        $message = $this->message('O:34:"App\Notifications\RemovedLongSince":0:{}');
        $service = Mockery::mock(PushNotificationService::class);
        $service->shouldNotReceive('send');

        (new SendMessageJob($message))->handle($service, $this->settings());

        $message->refresh();
        $this->assertSame('failed', (string) $message->delivery_status);
        $this->assertStringContainsString('App\Notifications\RemovedLongSince', $message->error_message);
    }

    public function test_a_readable_message_is_still_sent(): void
    {
        $message = $this->message(serialize(new ReadableNotification));
        $service = Mockery::mock(PushNotificationService::class);
        $service->shouldReceive('send')
            ->once()
            ->withArgs(fn ($subscription, array $payload): bool => $payload['title'] === 'Table 4')
            ->andReturnTrue();

        (new SendMessageJob($message))->handle($service, $this->settings());

        $this->assertSame('sent', (string) $message->refresh()->delivery_status);
    }

    private function message(string $serialized): Message
    {
        DB::table('pwa_notifications_push_subscriptions')->insert([
            'id' => '00000000-0000-0000-0000-000000000001',
            'endpoint' => 'https://push.example/sub',
            'public_key' => 'key',
            'auth_token' => 'token',
        ]);
        DB::table('pwa_notifications_broadcasts')->insert([
            'id' => '00000000-0000-0000-0000-000000000002',
            'trigger_type' => 'test',
        ]);

        return Message::query()->create([
            'broadcast_id' => '00000000-0000-0000-0000-000000000002',
            'push_subscription_id' => '00000000-0000-0000-0000-000000000001',
            'notification_type' => 'App\Notifications\RemovedLongSince',
            'data' => ['serialized' => $serialized],
        ]);
    }

    private function settings(): NotificationSettings
    {
        $settings = (new \ReflectionClass(NotificationSettings::class))->newInstanceWithoutConstructor();
        $settings->pwa_deliver_notifications = true;

        return $settings;
    }
}

class NotificationWithPhpError
{
    public function toWebPush(mixed $notifiable): WebPushMessage
    {
        throw new \TypeError('Wrong type');
    }
}

class ReadableNotification
{
    public function toWebPush(mixed $notifiable): WebPushMessage
    {
        return (new WebPushMessage)->title('Table 4');
    }
}
