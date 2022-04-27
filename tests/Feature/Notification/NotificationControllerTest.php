<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Notification\Entities\Notification;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;
    
    /**
     * @test
     */
    public function itChecksNotificationListingData(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $user = User::factory()->create();
        $notification = Notification::factory()->create();
        $response = $this->get(route('notification'));

        dd($response);

        $response->assertStatus(200);

    }
}
