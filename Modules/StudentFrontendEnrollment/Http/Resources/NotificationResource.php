<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\CourseBatch\Entities\CourseBatch;

class NotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    
                ])
            ),
            // 'batch_id' => $this->getBatch($this->batch_notification),
            'batch_id' => '',
            'categoryTitle' => $this->getCategory($this->category),
            'category_id' => $this->category->only('id'),
            'course_id' => '',
            'new_comments' => '',
            'package_id' => '',
            'read_at' => '',
            'start_date' => '',
            'tagTitle' => '',
        ];
    }

    private function getCategory($category){
        return $category->title;
    }

    private function getBatch($batch){
        return $batch;
    }
}
