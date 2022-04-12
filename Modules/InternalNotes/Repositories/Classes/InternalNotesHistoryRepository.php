<?php

namespace Modules\InternalNotes\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\InternalNotes\Entities\InternalNotesHistory;
use Modules\InternalNotes\Repositories\Interfaces\InternalNotesHistoryRepositoryInterface;

class InternalNotesHistoryRepository extends BaseRepository implements
    InternalNotesHistoryRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param InternalNotesHistory $model
     */
    public function __construct(InternalNotesHistory $model)
    {
        parent::__construct($model);
    }

   
}
