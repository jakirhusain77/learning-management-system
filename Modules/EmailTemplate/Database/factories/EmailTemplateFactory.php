<?php

namespace Modules\EmailTemplate\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Modules\Role\Entities\Role;

class EmailTemplateFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EmailTemplate::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $model = $this->model();
        return [
            'model_type' => $model,
            'model_id' => $model::firstOrCreate([
                'status' => 1,
                'name' => 'super-admin',
                'guard_name' => 'sanctum'
            ]),
            'status' => EmailTemplate::STATUS_ACTIVE,
            'mail_template' => $this->faker->randomHtml(),
            'email_type' => EmailTemplate::TYPE_COURSE_COMPLETION,
            'created_by' => User::factory()
        ];
    }

    public function model(): string
    {
        return Role::class;
    }
}
