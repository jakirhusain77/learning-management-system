<?php

namespace Modules\BookMaster\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\BookMaster\Entities\Book;

class BookFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Book::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'sku' => $this->faker->unique()->userName(),
            'is_send_able' => $this->faker->randomElement([
                Book::SEND_ABLE,
                Book::NOT_SEND_ABLE
            ])
        ];
    }
}
