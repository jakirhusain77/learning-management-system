<?php

namespace Modules\InternalNotes\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface StudentInternalNotesRepositoryInterface
{
    /**
     * @param $id
     * @return mixed
     */
    public function getInternalNotes($id): mixed;
}
