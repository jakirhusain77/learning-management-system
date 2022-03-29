<?php

namespace Modules\CoursePlanType\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\CoursePlanType\Entities\CoursePlanType;

class CoursePlanTypeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = CoursePlanType::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker
                ->unique()
                ->randomElement(['Basic', 'Standard', 'Pro', 'Premium']),
            'created_by' => User::factory()
        ];
    }
}
