<?php

namespace Tests\Feature\EmailTemplate;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Tests\TestCase;

class EmailTemplateControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatEnrollmentMcqScoreCanBeUpdated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $emailTemplate = EmailTemplate::factory()->create();
        $response = $this->put(
            route('email-templates.update', $emailTemplate->id),
            [
                'mail_template' => '<div><p>test</p><div></div></div>'
            ]
        );
        $response->assertOk();
        $this->assertEquals(
            'Email Template updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));

        $this->assertEquals(
            '<div><p>test</p><div></div></div>',
            $emailTemplate->fresh()->mail_template
        );
    }
}
