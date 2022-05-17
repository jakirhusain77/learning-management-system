<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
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
        $notification_category = NotificationCategory::factory()->create();
        $notification = Notification::factory()->create();
        $response = $this->get(route('notification.index'));

        $response->assertStatus(200);

    }

    /**
     * @test
     */
    // public function itChecksThatNotificationForRangeStoreIsWorking(): void
    // {
    //     Sanctum::actingAs(User::factory()->create());
    //     $notification_category = NotificationCategory::factory()->create();
    //     $user = User::factory()->create();

    //     $response = $this->post(route('notification.create_notification_for_specific_range'), [
    //         'title' => 'title',
    //         'content' => 'lorem ipsum dolor',
    //         'category_id' => $notification_category->id,
    //         'sent_at' => now(),
    //         'created_by' => $user->id,
    //     ]);
    //     // dd($response->json());
    //     $response->assertStatus(201);

    //     $this->assertEquals(
    //         'Notification For Created successfully',
    //         $response->json('message')
    //     );
    //     $this->assertEquals('success', $response->json('status'));
    // }
}
