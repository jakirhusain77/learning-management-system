<?php

namespace Modules\InternalNotes\Repositories\Interfaces;

interface StudentInternalNotesRepositoryInterface
{
    /**
     *
     * @param $id
     * @return mixed
     */
    public function getInternalNotes($id): mixed;
}
