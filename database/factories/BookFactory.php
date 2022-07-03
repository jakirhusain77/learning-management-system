<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'type' => $this->faker->randomElement([
                Book::COURSE_BOOK,
                Book::BOOTCAMP_BOOK
            ]),
            'name' => $this->faker->name()
        ];
    }
}
