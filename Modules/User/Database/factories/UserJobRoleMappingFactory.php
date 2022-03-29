<?php

namespace Modules\User\Database\factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\JobRole\Entities\JobRole;
use Modules\User\Entities\UserJobRoleMapping;

class UserJobRoleMappingFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = UserJobRoleMapping::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'job_role_id' => JobRole::factory()
        ];
    }
}
