<?php
namespace Modules\EvaluatorCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReasonMaping;

class EvaluatorCSATFormReasonMapingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EvaluatorCSATFormReasonMaping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'csat_id'       => EvaluatorCSATForm::factory(),
            'reason_id'     => EvaluatorCSATFormReason::factory(),
        ];
    }
}

