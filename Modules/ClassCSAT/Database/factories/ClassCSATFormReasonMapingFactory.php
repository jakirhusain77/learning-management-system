<?php
namespace Modules\ClassCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;

class ClassCSATFormReasonMapingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ClassCSATFormReasonMaping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'csat_id'       => ClassCSATForm::factory(),
            'reason_id'     => ClassCSATFormReason::factory(),
        ];
    }
}

