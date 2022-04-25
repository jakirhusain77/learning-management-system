<?php

namespace Modules\ClassCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\Student\Entities\Student;

class ClassCSATFormFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ClassCSATForm::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id' => Student::factory(),
            'class_date_relation_id' => ClassOccurranceDate::factory(),
            'rating' => $this->faker->numberBetween(1, 5)
        ];
    }
}
