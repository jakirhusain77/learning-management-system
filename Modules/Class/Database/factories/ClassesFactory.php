<?php
namespace Modules\Class\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;

class ClassesFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\Classes::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_name' => $this->faker->unique()->name(),
            'duration' => $this->faker->numberBetween(15, 60),
            'recommended_reading' => $this->faker->text(100),
            'status' => Classes::ONN,
            'zoom_id' => $this->faker->unique()->numberBetween(900000,999999),
            'zoom_uuid' => $this->faker->text(200),
            'zoom_start_url' => $this->faker->url(),
            'zoom_join_url' => $this->faker->url(),
            'zoom_host_video' => $this->faker->randomElement([1,0]),
            'zoom_mute_upon_entry' => $this->faker->randomElement([1,0]),
            'zoom_auto_recording' => $this->faker->randomElement(['local','cloud','none']),
            'zoom_account' => $this->faker->numberBetween(1, 600),
            'RecurrenceData' => $this->faker->text(20),
            'created_by' => User::factory()
        ];
    }
}

