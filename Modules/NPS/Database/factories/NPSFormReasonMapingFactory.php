<?php
namespace Modules\NPS\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;

class NPSFormReasonMapingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\NPS\Entities\NPSFormReasonMaping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'nps_id'    => NPSForm::factory(),
            'reason_id' => NPSFormReason::factory()
        ];
    }
}

