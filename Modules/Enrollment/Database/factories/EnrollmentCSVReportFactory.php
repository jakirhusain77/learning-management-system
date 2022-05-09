<?php

namespace Modules\Enrollment\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Enrollment\Entities\EnrollmentCSVReport;

class EnrollmentCSVReportFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EnrollmentCSVReport::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'file_name' => $this->faker->text(10) . "csv"
        ];
    }
}
