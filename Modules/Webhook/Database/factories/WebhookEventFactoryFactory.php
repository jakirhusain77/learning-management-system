<?php
namespace Modules\Webhook\Database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class WebhookEventFactoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = \Modules\Webhook\Entities\WebhookEventFactory::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            //
        ];
    }
}

