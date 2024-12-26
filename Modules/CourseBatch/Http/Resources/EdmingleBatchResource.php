<?php

namespace Modules\CourseBatch\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;

class EdmingleBatchResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
           'id'=>$this->id,
           'batch_date'=>$this->getBatchName($this->batch_id),
           'course_name'=>$this->getCourseName($this->course_id),
           'tutorName'=>$this->tutor_name,
           'edmingleBatchName'=>$this->edmingle_batch_name,
           'status'=>$this->status
        ];
    }

    private function getBatchName($batchId)
    {
        return CourseBatch::where('id',$batchId)->value('batch_date');
    }

    private function getCourseName($courseId)
    {
        return Course::where('id',$courseId)->value('course_name');
    }
}
