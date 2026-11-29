<?php

namespace BeegoodIT\LaravelPwa\Tests\Feature;

use BeegoodIT\LaravelPwa\Tests\TestCase;

class PushSubscriptionAuthTest extends TestCase
{
    /**
     * Guests are redirected to the host application's login route, which a bare test application does not have.
     */
    protected function defineRoutes($router): void
    {
        $router->get('/login', fn (): string => '')->name('login');
    }

    public function test_guest_cannot_store_a_push_subscription(): void
    {
        $this->post('/api/push-subscriptions', [
            'endpoint' => 'https://push.example/sub',
            'keys' => [
                'p256dh' => 'key',
                'auth' => 'token',
            ],
        ])->assertRedirect();
    }

    public function test_guest_cannot_delete_a_push_subscription(): void
    {
        $this->delete('/api/push-subscriptions', [
            'endpoint' => 'https://push.example/sub',
        ])->assertRedirect();
    }
}
