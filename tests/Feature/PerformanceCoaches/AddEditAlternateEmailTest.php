<?php

namespace Tests\Feature\PerformanceCoaches;

use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class AddEditAlternateEmailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function when_the_new_user_added_the_alternative_email_it_should_be_inseted_in_user_email_table_with_same_user_id_if_not_then_it_should_return_an_error(): void
    {
        // User Data is Inseting in database

        $user = User::factory(['status' => User::USER_APPROVED])->create();

        Sanctum::actingAs($user);

        // Data for Inserting the data in user_emails Table
        $userEmailData = [
            'user_id' => $user->id,
            'email' => 'rajdeep+500@lawsikho.in',
            'domain' => UserEmail::TYPE_SKILLARBITRAGE
        ];

        // User Email Data is inserted in database
        $userEmail = UserEmail::create($userEmailData);

        $this->assertDatabaseHas('user_emails', [
            'user_id' => $user->id,
            'email' =>  'rajdeep+500@lawsikho.in',
            'domain' => UserEmail::TYPE_SKILLARBITRAGE
        ]);

        $this->assertInstanceOf(UserEmail::class, $userEmail);

        //  Check if User_emails user_id is equal to  users table id
        $this->assertEquals($user->id, $userEmail->user_id);

        $url = route('users.store');

        $response = $this->get($url);

        $response->assertStatus(200);
    }

    public function when_the_user_the_updated_the_alternative_email_it_should_update_in_user_email_table_with_the_same_user_id_that_is_same_as_user_table_id_if_not_then_it_should_return_an_error(): void
    {
        // User Data is Inseting in database
        $user = User::factory(['status' => User::USER_APPROVED])->create();

        Sanctum::actingAs($user);

        // Data for Inserting the data in user_emails Table
        $userEmailData = [
            'user_id' => $user->id,
            'email' => 'rajdeep+1@lawsikho.com',
            'domain' => UserEmail::TYPE_SKILLARBITRAGE
        ];

        // User Email Data is inserted in database
        $userEmail = UserEmail::create($userEmailData);

        $this->assertDatabaseHas('user_emails', [
            'user_id' => $user->id,
            'email' => 'rajdeep+2@lawsikho.com',
            'domain' => UserEmail::TYPE_SKILLARBITRAGE
        ]);

        $this->assertInstanceOf(UserEmail::class, $userEmail);

        //  Check if User_emails user_id is equal to  users id table 
        $this->assertEquals($user->id, $userEmail->user_id);

        //  Check if User_emails email is equal to alternative email that we send in request 
        $this->assertEquals('rajdeep+2@lawsikho.com', $userEmail->email);

        $response = $this->get(route('users.update', ['user' => $user->id]));
       
        $response->assertStatus(200);
     
    }
}
