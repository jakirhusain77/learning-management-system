<?php

namespace Modules\EmailTemplate\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Model;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Modules\EmailTemplate\Repositories\Interfaces\EmailTemplateRepositoryInterface;
use Modules\Role\Entities\Role;

class EmailTemplateRepository extends BaseRepository implements
    EmailTemplateRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EmailTemplate $model
     */
    public function __construct(EmailTemplate $model)
    {
        parent::__construct($model);
    }

    /**
     * @param int $id
     * @return Model|null
     */
    public function EmailTemplateOfARole(int $id): Model|null
    {
        return $this->model
            ::query()
            ->where('model_type', Role::class)
            ->where('model_id', $id)
            ->first();
    }
}
