<?php
namespace Modules\EvaluatorCSAT\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;

class EvaluatorCSATFormFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EvaluatorCSATForm::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'student_id'    => Student::factory(),
            'result_id'     => Result::factory(),
            'evaluator_id'  => User::factory(),
            'rating'        => $this->faker->numberBetween(1, 5),
            'status'        => $this->faker->randomElement([
                                    EvaluatorCSATForm::STATUS_TYPE_1,
                                    EvaluatorCSATForm::STATUS_TYPE_2,
                                    EvaluatorCSATForm::STATUS_TYPE_3
                                ]),
        ];
    }
}

