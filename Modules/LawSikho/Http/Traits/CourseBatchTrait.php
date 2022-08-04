<?php

namespace Modules\LawSikho\Http\Traits;

use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseBatch\Http\Resources\SearchCourseBatchResource;

trait CourseBatchTrait
{
    public function course_batches()
    {
        $data = $this->lawsikhoRepo->allWithSearch();
        $res = [];
        if(count($data) > 0){
            foreach($data as $value){
                array_push($res, [
                    'id' => $value->id,
                    'batch_name' => $value->batch_date
                ]);
            }
        }
        return $res;
    }
}
