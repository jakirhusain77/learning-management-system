<?php

namespace Modules\LawSikho\Http\Traits;

use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseBatch\Http\Resources\SearchCourseBatchResource;

trait CourseBatchTrait
{
    public function course_batches()
    {
        return SearchCourseBatchResource::collection(
            $this->lawsikhoRepo->allWithSearch()
        )->additional([
            'meta' => [
                'total' => count($this->lawsikhoRepo->allWithSearch())
            ]
        ]);
    }
}
