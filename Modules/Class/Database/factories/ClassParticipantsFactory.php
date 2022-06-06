<?php
namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Student\Entities\Student;

class ClassParticipantsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\ClassParticipants::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_id' => Classes::factory(),
            'student_id' => Student::factory(),
            'zoom_meetng_id' => $this->faker->unique()->numberBetween(900000,999999),
            'zoom_user_id' => $this->faker->numberBetween(1, 600),
         ];
    }
}

