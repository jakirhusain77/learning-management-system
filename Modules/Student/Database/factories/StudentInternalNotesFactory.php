<?php
namespace Modules\Student\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Modules\Student\Entities\StudentInternalNotes;

class StudentInternalNotesFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Student\Entities\StudentInternalNotes::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'notes' => 'LS/' . $this->faker->unique()->randomNumber(),
            'student_id' => $this->faker->randomNumber(),
            'created_by' => User::factory()
        ];
    }
}

