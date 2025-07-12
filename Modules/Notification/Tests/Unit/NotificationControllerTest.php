<?php

namespace Modules\Notification\Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Http\Controllers\NotificationController;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Mockery;
use App\Models\User;

class NotificationControllerTest extends TestCase
{
    

    protected $controller;
    protected $mockRepository;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a mock repository
        $this->mockRepository = Mockery::mock(NotificationRepositoryInterface::class);
        
        // Create a test user
        $this->user = User::factory()->create();
        
        // Create the controller with mocked repository
        $this->controller = new NotificationController($this->mockRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function it_can_get_notifications_index_with_default_rows()
    {
        // Arrange
        $notifications = collect([
            new Notification(['id' => 1, 'title' => 'Test Notification']),
            new Notification(['id' => 2, 'title' => 'Another Notification'])
        ]);

        $this->mockRepository->shouldReceive('allWithSearch')
            ->with(
                ['*'],
                [
                    'category',
                    'tags.notificationTag',
                    'channel.notification_channel',
                    'course_notification.courses',
                    'batch_notification.batches',
                    'package_notification.packages'
                ],
                15
            )
            ->once()
            ->andReturn($notifications);

        $this->mockRepository->shouldReceive('total_notification')
            ->once()
            ->andReturn(10);

        $this->mockRepository->shouldReceive('total_pending_notification')
            ->once()
            ->andReturn(5);

        $this->mockRepository->shouldReceive('total_sent_notification')
            ->once()
            ->andReturn(5);

        $this->mockRepository->shouldReceive('allWithSearchWithOutPaginationCount')
            ->once()
            ->andReturn(10);

        // Act
        $response = $this->controller->index();

        // Assert
        $this->assertStatus($response, 200);
    }

    /** @test */
    public function it_can_get_notifications_index_with_custom_rows()
    {
        // Arrange
        $request = Request::create('/notifications', 'GET', ['rows' => 25]);
        app()->instance('request', $request);

        $notifications = collect([
            new Notification(['id' => 1, 'title' => 'Test Notification'])
        ]);

        $this->mockRepository->shouldReceive('allWithSearch')
            ->with(
                ['*'],
                [
                    'category',
                    'tags.notificationTag',
                    'channel.notification_channel',
                    'course_notification.courses',
                    'batch_notification.batches',
                    'package_notification.packages'
                ],
                25
            )
            ->once()
            ->andReturn($notifications);

        $this->mockRepository->shouldReceive('total_notification')
            ->once()
            ->andReturn(10);

        $this->mockRepository->shouldReceive('total_pending_notification')
            ->once()
            ->andReturn(5);

        $this->mockRepository->shouldReceive('total_sent_notification')
            ->once()
            ->andReturn(5);

        $this->mockRepository->shouldReceive('allWithSearchWithOutPaginationCount')
            ->once()
            ->andReturn(10);

        // Act
        $response = $this->controller->index();

        // Assert
        $this->assertNotNull($response);
        $this->assertInstanceOf(\Illuminate\Http\Resources\Json\AnonymousResourceCollection::class, $response);
    }

    /** @test */
    public function it_can_show_notification_with_related_data()
    {
        // Arrange
        $notification = new Notification([
            'id' => 1,
            'title' => 'Test Notification',
            'content' => 'Test content',
            'request_data' => json_encode([
                'category_id' => 1,
                'tag_id' => 1,
                'channel_id' => 1,
                'radio' => 'now'
            ])
        ]);

        $category = new NotificationCategory(['id' => 1, 'name' => 'Test Category']);
        $tags = new NotificationTags(['id' => 1, 'name' => 'Test Tag']);
        $channel = new NotificationChannel(['id' => 1, 'name' => 'Test Channel']);

        // Mock the find methods
        Notification::shouldReceive('find')
            ->with(1)
            ->once()
            ->andReturn($notification);

        NotificationCategory::shouldReceive('find')
            ->with(1)
            ->once()
            ->andReturn($category);

        NotificationTags::shouldReceive('find')
            ->with(1)
            ->once()
            ->andReturn($tags);

        NotificationChannel::shouldReceive('find')
            ->with(1)
            ->once()
            ->andReturn($channel);

        // Act
        $response = $this->controller->show(1);

        // Assert
        $this->assertNotNull($response);
        $this->assertEquals(200, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertEquals('Success', $responseData['message']);
        $this->assertEquals('success', $responseData['status']);
    }

    /** @test */
    public function it_can_update_notification_with_now_schedule()
    {
        // Arrange
        $this->actingAs($this->user);

        $notification = new Notification([
            'id' => 1,
            'title' => 'Old Title',
            'content' => 'Old content',
            'request_data' => json_encode([
                'student_id' => 1,
                'course_id' => 1
            ])
        ]);

        $request = new Request([
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category_id' => 2,
            'radio' => 'now'
        ]);

        Notification::shouldReceive('find')
            ->with(1)
            ->once()
            ->andReturn($notification);

        $notification->shouldReceive('save')
            ->once()
            ->andReturn(true);

        // Act
        $response = $this->controller->update($request, 1);

        // Assert
        $this->assertNotNull($response);
        $this->assertEquals('Updated Title', $notification->title);
        $this->assertEquals('Updated content', $notification->content);
        $this->assertEquals(2, $notification->category_id);
        $this->assertEquals($this->user->id, $notification->created_by);
        $this->assertEquals('now', json_decode($notification->request_data)->radio);
    }

    /** @test */
    public function it_can_update_notification_with_later_schedule()
    {
        // Arrange
        $this->actingAs($this->user);

        $notification = new Notification([
            'id' => 1,
            'title' => 'Old Title',
            'content' => 'Old content',
            'request_data' => json_encode([
                'batch_id' => 1,
                'package_id' => 1
            ])
        ]);

        $scheduledTime = '2024-12-31 10:00:00';
        $request = new Request([
            'title' => 'Updated Title',
            'content' => 'Updated content',
            'category_id' => 2,
            'radio' => 'later',
            'scheduled_time' => $scheduledTime
        ]);

        Notification::shouldReceive('find')
            ->with(1)
            ->once()
            ->andReturn($notification);

        $notification->shouldReceive('save')
            ->once()
            ->andReturn(true);

        // Act
        $response = $this->controller->update($request, 1);

        // Assert
        $this->assertNotNull($response);
        $this->assertEquals('Updated Title', $notification->title);
        $this->assertEquals('Updated content', $notification->content);
        $this->assertEquals(2, $notification->category_id);
        $this->assertEquals($this->user->id, $notification->created_by);
        $this->assertEquals($scheduledTime, $notification->scheduled_time);
    }

    /** @test */
    public function it_validates_required_fields_for_update()
    {
        // Arrange
        $this->actingAs($this->user);

        $request = new Request([
            'title' => '',
            'content' => '',
            'category_id' => '',
            'radio' => ''
        ]);

        // Act & Assert
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->controller->update($request, 1);
    }

    /** @test */
    public function it_validates_scheduled_time_when_radio_is_later()
    {
        // Arrange
        $this->actingAs($this->user);

        $request = new Request([
            'title' => 'Test Title',
            'content' => 'Test content',
            'category_id' => 1,
            'radio' => 'later'
            // Missing scheduled_time
        ]);

        // Act & Assert
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->controller->update($request, 1);
    }

    /** @test */
    public function it_can_upload_image_successfully()
    {
        // Arrange
        Storage::fake('s3');
        
        $file = UploadedFile::fake()->image('test-image.jpg', 100, 100);
        
        $request = new Request();
        $request->files->set('file', $file);

        // Mock Storage facade
        Storage::shouldReceive('disk')
            ->with('s3')
            ->andReturnSelf();

        Storage::shouldReceive('url')
            ->andReturn('https://s3.amazonaws.com/uploads/text_editor/test-image.jpg');

        // Act
        $response = $this->controller->image_upload($request);

        // Assert
        $this->assertNotNull($response);
        $this->assertEquals(200, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertEquals('Success', $responseData['message']);
        $this->assertEquals('success', $responseData['status']);
        $this->assertArrayHasKey('image_path', $responseData['data']);
    }

    /** @test */
    public function it_validates_image_file_type()
    {
        // Arrange
        $file = UploadedFile::fake()->create('document.pdf', 100);
        
        $request = new Request();
        $request->files->set('file', $file);

        // Act & Assert
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->controller->image_upload($request);
    }

    /** @test */
    public function it_validates_image_file_size()
    {
        // Arrange
        $file = UploadedFile::fake()->image('large-image.jpg')->size(15000); // 15MB
        
        $request = new Request();
        $request->files->set('file', $file);

        // Act & Assert
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->controller->image_upload($request);
    }

    /** @test */
    public function it_handles_image_upload_exception()
    {
        // Arrange
        Storage::fake('s3');
        
        $file = UploadedFile::fake()->image('test-image.jpg');
        
        $request = new Request();
        $request->files->set('file', $file);

        // Mock Storage to throw exception
        Storage::shouldReceive('disk')
            ->with('s3')
            ->andThrow(new \Exception('Storage error'));

        // Act
        $response = $this->controller->image_upload($request);

        // Assert
        $this->assertNotNull($response);
        $this->assertEquals(422, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertEquals('error', $responseData['status']);
        $this->assertStringContainsString('Please try after sometime', $responseData['message']);
    }

    /** @test */
    public function it_requires_file_for_image_upload()
    {
        // Arrange
        $request = new Request();

        // Act & Assert
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->controller->image_upload($request);
    }
} 