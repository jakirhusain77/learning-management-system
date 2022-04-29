<?php

namespace Modules\EmailTemplate\Repositories\Interfaces;

use Illuminate\Database\Eloquent\Model;

interface EmailTemplateRepositoryInterface
{
    /**
     * @param int $id
     * @return Model|null
     */
    public function EmailTemplateOfARole(int $id): Model|null;
}
