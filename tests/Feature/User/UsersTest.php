<?php

namespace Tests\Feature\User;

use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Country\Entities\Country;
use Modules\Result\Entities\Result;
use Tests\TestCase;

class UsersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllUsersInPaginateWay(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);
        app(DatabaseSeeder::class)->call(CountrySeeder::class);
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        User::factory()
            ->count(10)
            ->create(['created_by' => $user->id]);
        $response = $this->get('/api/v1/users');
        $response->assertOk();
        $response->assertJsonCount(11, 'data');
        $this->assertNotNull($response->json('data')[0]['id']);
        $this->assertNotNull($response->json('meta'));
        $this->assertNotNull($response->json('links'));
    }

    /**
     * @test
     */
    public function itChecksThatUserCanBeStored(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);
        Sanctum::actingAs(User::factory()->create());
        $country = Country::query()->first();

        $response = $this->post(route('users.store'), [
            'title' => 'Mr.',
            'first_name' => 'Umair',
            'last_name' => 'Raza',
            'email' => 'uamir@admin.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'kanboard_id' => '121',
            'calendly_link' => 'http://calendly.com',
            'forum_text' => 'text line',
            'forum_token_time' => ' ',
            'status' => '1',
            'role' => 'super-admin',
            'phone' => '+913026754565',
            'country_id' => $country->id
        ]);
        $response->assertSessionHasNoErrors()->assertStatus(201);
        $this->assertEquals(
            'User Created Successfully',
            $response->json('message')
        );
        $this->assertEquals('Umair', $response->json('data.user.first_name'));
        $this->assertEquals('Raza', $response->json('data.user.last_name'));
        $this->assertEquals(
            'uamir@admin.com',
            $response->json('data.user.email')
        );
        $this->assertEquals(
            'http://calendly.com',
            $response->json('data.user.calendly_link')
        );
        $this->assertEquals('121', $response->json('data.user.kanboard_id'));
        $this->assertEquals(
            'text line',
            $response->json('data.user.forum_text')
        );
        $this->assertDatabaseHas('users', ['email' => 'uamir@admin.com']);
    }

    /**
     * @test
     */
    public function itChecksThatUserCanBeUpdated(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $country = Country::query()->first();

        $response = $this->put(route('users.update', $user->id), [
            'first_name' => 'Umair',
            'user_id' => $user->id,
            'last_name' => 'Raza',
            'email' => 'uamir@admin.com',
            'kanboard_id' => '121',
            'forum_text' => 'text line',
            'forum_token_time' => ' ',
            'status' => '1',
            'role' => 'admin',
            'calendly_link' => 'http://calendly.com',
            'phone' => '+913026754565',
            'country_id' => $country->id
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertOk();
        $this->assertEquals('Umair', $response->json('data.user.first_name'));
        $this->assertEquals('Raza', $response->json('data.user.last_name'));
        $this->assertEquals(
            'uamir@admin.com',
            $response->json('data.user.email')
        );
        $this->assertEquals(
            'http://calendly.com',
            $response->json('data.user.calendly_link')
        );
        $this->assertEquals('121', $response->json('data.user.kanboard_id'));
        $this->assertEquals(
            'text line',
            $response->json('data.user.forum_text')
        );
        $this->assertEquals(
            null,
            $response->json('data.user.forum_token_time')
        );
        $this->assertEquals('1', $response->json('data.user.status'));
        $this->assertEquals(
            'admin',
            $response->json('data.user.roles')[0]['name']
        );
        $this->assertEquals(
            '+913026754565',
            $response->json('data.user.phone')
        );
        $this->assertEquals(
            $country->name,
            $response->json('data.user.country.name')
        );
    }

    public function itChecksThatUserCanBeDeleted(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');

        $userForDeleting = User::factory()->create();
        $this->delete(route('users.destroy', $userForDeleting->id));
        $this->assertSoftDeleted('users', [
            'id' => $userForDeleting->id,
            'email' => $userForDeleting->email
        ]);
    }

    /**
     * @test
     */
    public function itSearchUsersWithTheRoleEvaluator(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');
        User::factory()
            ->count(7)
            ->create()
            ->each(function ($user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->count(5)
            ->create()
            ->each(function ($user) {
                $user->assignRole('evaluator');
            });

        $response = $this->get(route('users.search', ['type' => 'evaluator']));
        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itSearchUsersWithTheRoleStudentCoach(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');
        User::factory()
            ->count(2)
            ->create()
            ->each(function ($user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->count(5)
            ->create()
            ->each(function ($user) {
                $user->assignRole('student coach');
            });

        $response = $this->get(
            route('users.search', ['type' => 'student-coach'])
        );
        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itSearchUsersWithTheRoleWritingCoach(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');
        User::factory()
            ->count(7)
            ->create()
            ->each(function ($user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->count(5)
            ->create()
            ->each(function ($user) {
                $user->assignRole('writing coach');
            });

        $response = $this->get(
            route('users.search', ['type' => 'writing-coach'])
        );
        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itSearchUsersWithTheRoleCareerGuide(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');
        User::factory()
            ->count(3)
            ->create()
            ->each(function ($user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->count(5)
            ->create()
            ->each(function ($user) {
                $user->assignRole('career guide');
            });

        $response = $this->get(
            route('users.search', ['type' => 'career-guide'])
        );
        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itSearchUsersWithTheRolePlacementsTeam(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');
        User::factory()
            ->count(7)
            ->create()
            ->each(function ($user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->count(5)
            ->create()
            ->each(function ($user) {
                $user->assignRole('placements team');
            });

        $response = $this->get(
            route('users.search', ['type' => 'placements-team'])
        );
        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itSearchUsersWithTheRoleFreelancingTeam(): void
    {
        app(DatabaseSeeder::class)->call(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $user->assignRole('super-admin');
        User::factory()
            ->count(3)
            ->create()
            ->each(function ($user) {
                $user->assignRole('admin');
            });
        User::factory()
            ->count(5)
            ->create()
            ->each(function ($user) {
                $user->assignRole('freelancing team');
            });

        $response = $this->get(
            route('users.search', ['type' => 'freelancing-team'])
        );
        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itListsAllTheUserNotifications(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $result = Result::factory()->create();
        $this->get(route('results.send-email', $result->id));
        $response = $this->get(route('users.notifications.index'));
        $response->assertOk()->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function itListsAllTheUserUnReadNotifications(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $result = Result::factory()->create();
        $this->get(route('results.send-email', $result->id));
        $this->get(route('results.send-email', $result->id));
        $this->get(route('results.send-email', $result->id));
        $this->get(route('results.send-email', $result->id));
        $this->get(route('results.send-email', $result->id));
        $this->get(route('results.send-email', $result->id));
        $this->get(route('results.send-email', $result->id));
        $response = $this->get(route('users.notifications.un-read'));
        $response->assertOk()->assertJsonCount(5, 'data.notifications');
        $this->assertEquals(5, $response->json('data.notifications_count'));
    }

    /**
     * @test
     */
    public function itListsThatWeCanMarkUserNotificationsAsRead(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $result = Result::factory()->create();
        $this->get(route('results.send-email', $result->id));
        $listResponse = $this->get(route('users.notifications.index'));
        $response = $this->get(
            route(
                'users.notifications.mark-single-as-read',
                $listResponse->json('data.0.id')
            )
        );
        $response->assertOk();
        $this->assertEquals(
            'Notification marked as read',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itListsThatWeCanMarkAllUserNotificationsAsRead(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $result = Result::factory()->create();
        $this->get(route('results.send-email', $result->id));
        $this->get(route('results.send-email', $result->id));
        $listResponse = $this->get(route('users.notifications.index'));
        $response = $this->get(route('users.notifications.mark-all-as-read'));
        $response->assertOk();
        $this->assertEquals(
            'Notifications marked as read',
            $response->json('message')
        );
    }
}
