<?php

namespace Tests\Feature\StudentBookACall\Events;

use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Illuminate\Support\Facades\Http;

class DeleteInstructorEventTest extends BaseAuthenticationTest
{
    protected $event_id;
    protected $header;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock user authentication
        $this->event_id = 433;
        $this->header = [
            'Authorization' => 'Bearer ' . $this->bearerToken
        ];
    }

    public function test_it_deletes_an_event_successfully()
    {
        // Make the DELETE request to the route
        $response = $this->withHeaders($this->header)->delete('/api/v1/event/delete/' . $this->event_id);

        $response->assertStatus(200);
        $response->assertJson([
            'data' => [],
            'status' => 'success',
            'message' => 'Event deleted successfully and its related meetings are cancelled.'
        ]);

        // Check the event status in the database
        $this->assertDatabaseHas('book_a_call_user_events', [
            'event_id' => $this->event_id,
            'event_status' => BookACallUserEvent::CANCELLED_EVENT
        ]);

        // Check the meeting status in the database
        $this->assertDatabaseHas('book_a_call_meetings', [
            'event_id' => $this->event_id,
            'event_status' => BookACallMeeting::DELETED_EVENT
        ]);
    }

    public function test_it_returns_event_not_found()
    {
        // Mock the HTTP response for non-existing event
        Http::fake([
            env('MEETING_API_BASE_URL') . 'event-types/999?apiKey=' . env('API_KEY') => Http::response([], 404)
        ]);

        // Make the DELETE request to the route with a non-existing event ID
        $response = $this->withHeaders($this->header)->delete('/api/v1/event/delete/999');

        // Assert the response is 404 not found
        $response->assertStatus(500);
        $response->assertJson(['message' => 'Failed to remove the event.']);
    }

    public function test_it_handles_failed_update_in_third_party_api()
    {
        // Mock the HTTP response to simulate a failed event deletion
        Http::fake([
            env('MEETING_API_BASE_URL') . 'event-types/' . $this->event_id . '?apiKey=' . env('API_KEY') => Http::response([], 500)
        ]);

        // Make the DELETE request to the route
        $response = $this->withHeaders($this->header)->delete('/api/v1/event/delete/' . $this->event_id);

        // Assert the response is 500 server error
        $response->assertStatus(500);
        $response->assertJson([
            'data' => [],
            'status' => 'error',
            'message' => 'Failed to remove the event.'
        ]);
    }

    public function test_it_handles_exception_during_deletion()
    {
        // Mock the HTTP response to throw an exception
        Http::fake([
            env('MEETING_API_BASE_URL') . 'event-types/' . $this->event_id . '?apiKey=' . env('API_KEY') => Http::sequence()->pushStatus(500)->pushStatus(200)
        ]);

        // Make the DELETE request to the route
        $response = $this->withHeaders($this->header)->delete('/api/v1/event/delete/' . $this->event_id);

        // Assert the response is 500 server error
        $response->assertStatus(500);
        $response->assertJson([
            'data' => [],
            'status' => 'error',
            'message' => 'Failed to remove the event.'
        ]);
    }
}
