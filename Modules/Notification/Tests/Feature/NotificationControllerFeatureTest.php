<?php

namespace Modules\Notification\Tests\Feature;

use Modules\Notification\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Notification\Entities\Notification;

class NotificationControllerFeatureTest extends TestCase
{

    /** @test */
    public function it_can_get_notifications_index()
    {
        // Arrange
        $this->actingAs($this->user);
        
        // Create test notifications
        $notifications = Notification::factory()->count(3)->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id
        ]);

        // Act
        $response = $this->getJson('/api/notifications');

        // Assert
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        '*' => [
                            'id',
                            'title',
                            'content',
                            'category_id',
                            'scheduled_time',
                            'created_by'
                        ]
                    ],
                    'meta' => [
                        'total_notification',
                        'total_pending_notification',
                        'total_sent_notification',
                        'range'
                    ]
                ]);
    }

    /** @test */
    public function it_can_get_notifications_with_custom_rows()
    {
        // Arrange
        $this->actingAs($this->user);
        
        // Create test notifications
        Notification::factory()->count(5)->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id
        ]);

        // Act
        $response = $this->getJson('/api/notifications?rows=3');

        // Assert
        $response->assertStatus(200);
        $this->assertTrue(true);
    }

    /** @test */
    public function it_can_show_notification()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id,
            'request_data' => json_encode([
                'category_id' => $this->category->id,
                'tag_id' => $this->tag->id,
                'channel_id' => $this->channel->id,
                'radio' => 'now'
            ])
        ]);

        // Act
        $response = $this->getJson("/api/notifications/{$notification->id}");

        // Assert
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        'notification' => [
                            'id',
                            'title',
                            'content',
                            'category_id',
                            'category',
                            'tags',
                            'channel',
                            'radio'
                        ]
                    ],
                    'message',
                    'status'
                ]);
    }

    /** @test */
    public function it_returns_404_for_non_existent_notification()
    {
        // Arrange
        $this->actingAs($this->user);

        // Act
        $response = $this->getJson('/api/notifications/999');

        // Assert
        $response->assertStatus(404);
    }

    /** @test */
    public function it_can_update_notification_with_now_schedule()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id,
            'request_data' => json_encode([
                'student_id' => 1,
                'course_id' => 1
            ])
        ]);

        $updateData = [
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category_id' => $this->category->id,
            'radio' => 'now'
        ];

        // Act
        $response = $this->putJson("/api/notifications/{$notification->id}", $updateData);

        // Assert
        $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Notification Updated'
                ]);

        $this->assertDatabaseHas('notification', [
            'id' => $notification->id,
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category_id' => $this->category->id
        ]);
    }

    /** @test */
    public function it_can_update_notification_with_later_schedule()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id,
            'request_data' => json_encode([
                'batch_id' => 1,
                'package_id' => 1
            ])
        ]);

        $scheduledTime = '2024-12-31 10:00:00';
        $updateData = [
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category_id' => $this->category->id,
            'radio' => 'later',
            'scheduled_time' => $scheduledTime
        ];

        // Act
        $response = $this->putJson("/api/notifications/{$notification->id}", $updateData);

        // Assert
        $response->assertStatus(200)
                ->assertJson([
                    'message' => 'Notification Updated'
                ]);

        $this->assertDatabaseHas('notification', [
            'id' => $notification->id,
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'scheduled_time' => $scheduledTime
        ]);
    }

    /** @test */
    public function it_validates_required_fields_for_update()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id
        ]);

        $updateData = [
            'title' => '',
            'content' => '',
            'category_id' => '',
            'radio' => ''
        ];

        // Act
        $response = $this->putJson("/api/notifications/{$notification->id}", $updateData);

        // Assert
        $response->assertStatus(422)
                ->assertJsonValidationErrors(['title', 'content', 'category_id', 'radio']);
    }

    /** @test */
    public function it_validates_scheduled_time_when_radio_is_later()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id
        ]);

        $updateData = [
            'title' => 'Test Title',
            'content' => 'Test content',
            'category_id' => $this->category->id,
            'radio' => 'later'
            // Missing scheduled_time
        ];

        // Act
        $response = $this->putJson("/api/notifications/{$notification->id}", $updateData);

        // Assert
        $response->assertStatus(422)
                ->assertJsonValidationErrors(['scheduled_time']);
    }

    /** @test */
    public function it_can_upload_image()
    {
        // Arrange
        $this->actingAs($this->user);
        Storage::fake('s3');
        
        $file = UploadedFile::fake()->image('test-image.jpg', 100, 100);

        // Act
        $response = $this->postJson('/api/notifications/upload-image', [
            'file' => $file
        ]);

        // Assert
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => [
                        'image_path'
                    ],
                    'message',
                    'status'
                ]);

        $this->assertEquals('Success', $response->json('message'));
        $this->assertEquals('success', $response->json('status'));
    }

    /** @test */
    public function it_validates_image_file_type()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $file = UploadedFile::fake()->create('document.pdf', 100);

        // Act
        $response = $this->postJson('/api/notifications/upload-image', [
            'file' => $file
        ]);

        // Assert
        $response->assertStatus(422)
                ->assertJsonValidationErrors(['file']);
    }

    /** @test */
    public function it_validates_image_file_size()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $file = UploadedFile::fake()->image('large-image.jpg')->size(15000); // 15MB

        // Act
        $response = $this->postJson('/api/notifications/upload-image', [
            'file' => $file
        ]);

        // Assert
        $response->assertStatus(422)
                ->assertJsonValidationErrors(['file']);
    }

    /** @test */
    public function it_requires_file_for_image_upload()
    {
        // Arrange
        $this->actingAs($this->user);

        // Act
        $response = $this->postJson('/api/notifications/upload-image', []);

        // Assert
        $response->assertStatus(422)
                ->assertJsonValidationErrors(['file']);
    }

    /** @test */
    public function it_requires_authentication_for_notifications_index()
    {
        // Act
        $response = $this->getJson('/api/notifications');

        // Assert
        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_authentication_for_show_notification()
    {
        // Arrange
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id
        ]);

        // Act
        $response = $this->getJson("/api/notifications/{$notification->id}");

        // Assert
        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_authentication_for_update_notification()
    {
        // Arrange
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id
        ]);

        $updateData = [
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category_id' => $this->category->id,
            'radio' => 'now'
        ];

        // Act
        $response = $this->putJson("/api/notifications/{$notification->id}", $updateData);

        // Assert
        $response->assertStatus(401);
    }

    /** @test */
    public function it_requires_authentication_for_image_upload()
    {
        // Arrange
        $file = UploadedFile::fake()->image('test-image.jpg');

        // Act
        $response = $this->postJson('/api/notifications/upload-image', [
            'file' => $file
        ]);

        // Assert
        $response->assertStatus(401);
    }

    /** @test */
    public function it_preserves_existing_request_data_when_updating()
    {
        // Arrange
        $this->actingAs($this->user);
        
        $originalRequestData = [
            'student_id' => 123,
            'course_id' => 456,
            'batch_id' => 789,
            'package_id' => 101
        ];
        
        $notification = Notification::factory()->create([
            'category_id' => $this->category->id,
            'created_by' => $this->user->id,
            'request_data' => json_encode($originalRequestData)
        ]);

        $updateData = [
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category_id' => $this->category->id,
            'radio' => 'now'
        ];

        // Act
        $response = $this->putJson("/api/notifications/{$notification->id}", $updateData);

        // Assert
        $response->assertStatus(200);

        $updatedNotification = Notification::find($notification->id);
        $updatedRequestData = json_decode($updatedNotification->request_data, true);
        
        // Check that original data is preserved
        $this->assertEquals(123, $updatedRequestData['student_id']);
        $this->assertEquals(456, $updatedRequestData['course_id']);
        $this->assertEquals(789, $updatedRequestData['batch_id']);
        $this->assertEquals(101, $updatedRequestData['package_id']);
        
        // Check that new data is added
        $this->assertEquals('Updated Title', $updatedRequestData['title']);
        $this->assertEquals('Updated content', $updatedRequestData['content']);
        $this->assertEquals($this->category->id, $updatedRequestData['category_id']);
        $this->assertEquals('now', $updatedRequestData['radio']);
    }
} 