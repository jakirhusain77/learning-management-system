<?php
namespace Modules\AssignmentSendingLog\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;

class AssignmentLogFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AssignmentLog::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'process_id' => $this->faker->numberBetween(900157,999999),
            'assignment_type' => $this->faker->randomElement([
                AssignmentLog::NORMAL,
                AssignmentLog::CSV
            ]),
            'server_request' => $this->faker->text(200),
            'csv_file_location' => $this->faker->url(),
            'created_by' => User::factory()
        ];
    }
}

