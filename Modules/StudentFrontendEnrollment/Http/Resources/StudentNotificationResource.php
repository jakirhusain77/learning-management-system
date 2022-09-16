<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class StudentNotificationResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->notification->title,
            'category' => $this->notification->category->title,
            'tag' => $this->notification->tags->first()?->notificationTag
                ?->title,
            'description' => $this->notification->content,
            'createdBy' => $this->notification->creator->first_name,
            'createdAt' => Carbon::make($this->created_at)?->format(
                'Y-m-d H:i'
            ),
            'sentAt' => Carbon::make($this->notification->sent_at)?->format(
                'Y-m-d H:i'
            ),
            'numbersOfComments' => $this->notification->comment_count,
            'read' => !is_null($this->read_at) ? 'Y' : 'N',
            'activityAlertCount' => (int) $this->notification->new_comments
        ];
    }
}
