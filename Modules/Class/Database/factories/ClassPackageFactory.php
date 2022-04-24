<?php
namespace Modules\Class\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Class\Entities\Classes;
use Modules\Package\Entities\Package;

class ClassPackageFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Class\Entities\ClassPackage::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'class_id' => Classes::factory(),
            'package_id'=> Package::factory()
         ];
    }
}

