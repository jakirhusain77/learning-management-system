<?php

namespace Modules\Country\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Country\Entities\Country;

class CountryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Country::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'short' => 'IN',
            'name' => 'INDIA',
            'common_name' => 'India',
            'iso3' => 'IND',
            'num_code' => 356,
            'phone_code' => 91
        ];
    }
}
