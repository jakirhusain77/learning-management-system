<?php

namespace Modules\Notification\Tests;

use Tests\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\NotificationChannel;
use App\Models\User;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $category;
    protected $tag;
    protected $channel;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test user
        $this->user = User::factory()->create();
        
        // Create test data
        $this->category = NotificationCategory::create([
            'name' => 'Test Category',
            'description' => 'Test category description',
            'status' => 1
        ]);
        
        $this->tag = NotificationTags::create([
            'name' => 'Test Tag',
            'description' => 'Test tag description',
            'status' => 1
        ]);
        
        $this->channel = NotificationChannel::create([
            'name' => 'Test Channel',
            'description' => 'Test channel description',
            'status' => 1
        ]);
    }

    /**
     * Create a notification with default test data
     */
    protected function createNotification($attributes = [])
    {
        $defaultAttributes = [
            'title' => 'Test Notification',
            'content' => 'Test notification content',
            'category_id' => $this->category->id,
            'created_by' => $this->user->id,
            'request_data' => json_encode([
                'category_id' => $this->category->id,
                'tag_id' => $this->tag->id,
                'channel_id' => $this->channel->id,
                'radio' => 'now'
            ]),
            'scheduled_time' => now(),
            'status' => 1
        ];

        return Notification::create(array_merge($defaultAttributes, $attributes));
    }

    /**
     * Get valid notification update data
     */
    protected function getValidUpdateData($attributes = [])
    {
        $defaultData = [
            'title' => 'Updated Notification',
            'content' => 'Updated notification content',
            'category_id' => $this->category->id,
            'radio' => 'now'
        ];

        return array_merge($defaultData, $attributes);
    }

    /**
     * Get valid image upload data
     */
    protected function getValidImageUploadData()
    {
        return [
            'file' => \Illuminate\Http\UploadedFile::fake()->image('test-image.jpg', 100, 100)
        ];
    }

    /**
     * Assert that the response has the correct API structure
     */
    protected function assertApiResponse($response, $statusCode = 200)
    {
        $response->assertStatus($statusCode)
                ->assertJsonStructure([
                    'data',
                    'message',
                    'status'
                ]);
    }

    /**
     * Assert that the response indicates success
     */
    protected function assertApiSuccess($response, $message = null)
    {
        $this->assertApiResponse($response);
        
        $responseData = $response->json();
        $this->assertEquals('success', $responseData['status']);
        
        if ($message) {
            $this->assertEquals($message, $responseData['message']);
        }
    }

    /**
     * Assert that the response indicates an error
     */
    protected function assertApiError($response, $statusCode = 422)
    {
        $this->assertApiResponse($response, $statusCode);
        
        $responseData = $response->json();
        $this->assertEquals('error', $responseData['status']);
    }
} 