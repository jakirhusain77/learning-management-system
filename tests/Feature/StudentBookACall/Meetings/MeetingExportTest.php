<?php
namespace Tests\Feature\StudentBookACall\Meetings;
use Tests\Feature\StudentBookACall\BaseAuthenticationTest;
use Illuminate\Support\Facades\Queue;
use Modules\StudentBookACall\Jobs\MeetingsCsvExportJob;
use App\Models\User;
class MeetingExportTest extends BaseAuthenticationTest
{
    protected $header;
    protected function setUp(): void
    {
        parent::setUp();
        $this->header = ['Authorization' => 'Bearer ' . $this->bearerToken];
    }
    public function test_authenticated_user_can_exoport_instructor_meetings()
    {
        $response = $this->withHeaders($this->header)->get('/api/v1/export/meetings/2');
        // Assert the response status
        $response->assertStatus(200);
        $response->assertJson([
            'message' => 'Mettings CSV file exporting started'
        ]);
        $response->assertJson([
            'status' => 'success'
        ]);
    }
    public function test_unauthenticated_user_cannot_exoport_instructor_meetings()
    {
        // Make a GET request to the events endpoint without authentication
        $result = $this->get('/api/v1/export/meetings/2');
        // Assert that the result is unauthorized (401 status code)
        $result->assertStatus(401);
    }
}
