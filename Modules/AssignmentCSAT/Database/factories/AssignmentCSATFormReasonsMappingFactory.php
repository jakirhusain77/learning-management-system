<?php
namespace Modules\AssignmentCSAT\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasonsMapping;

class AssignmentCSATFormReasonsMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AssignmentCSATFormReasonsMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'csat_id' => AssignmentCSATForm::factory(),
            'reason_id' => AssignmentCSATFormReasons::factory()

        ];
    }
}

