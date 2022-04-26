<?php

namespace Modules\Result\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Student\Http\Resources\StudentResource;

class EvaluatorDetailsResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'title',
                    'first_name',
                    'last_name',
                    'email',
                    'calendly_link',
                    'country_id',
                    'phone',
                    'status',
                    'kanboard_id',
                    'forum_text',
                    'forum_token_time',
                    'email_verified_at',
                    'created_by',
                    'updated_by',
                    'deleted_at',
                    
                ])
            )
        ];
    }
}
