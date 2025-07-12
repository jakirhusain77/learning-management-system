<?php

namespace Modules\Notification\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\NotificationTags;
use Modules\Package\Entities\Package;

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

        $request_data = json_decode($this->request_data);
        

        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'id',
                    'content',
                    'title',
                    'scheduled_time',
                    'new_comments',
                    'category_id',
                    'status',
                ])
            ),
            'sent_at' =>$this->sent_at ? date(
                'Y-m-d G:i:s',
                strtotime($this->sent_at)
            ) : null,
            'category' => $this->category->only('title') ?? NotificationCategory::find($this->request->category_id)->only('title'),
            'tags' => $this->tags != [] ? $this->tags->map(function ($tag) {
                return $tag->notificationTag->only('id', 'title');
            }):NotificationTags::select('id', 'title')->whereIn('id', [(int)$request_data->tag_id])->get()->toArray(),
            'channel' => $this->channel != [] ? $this->channel->map(function ($channel) {
                return $channel->notificationChannel->only('id', 'title');
            }):NotificationChannel::select('id', 'title')->whereIn('id', [(int)$request_data->channel_id])->get()->toArray(),
            'course_notification' => $this->course_notification != [] ? $this->course_notification->map(function ($course) {
                return $course->courses->only('id', 'course_name');
            }):Course::select('id', 'course_name')->whereIn('id', [(int)$request_data->course_id])->get()->toArray(),
            'batch_notification' => $this->batch_notification != [] ? $this->batch_notification->map(function ($batch) {
                return $batch->batches->only('id', 'batch_date');
            }):CourseBatch::select('id', 'batch_date')->whereIn('id', [(int)$request_data->batch_id])->get()->toArray(),
            'package_notification' => $this->package_notification != [] ? $this->package_notification->map(function ($package) {
                return $package->packages->only('id', 'name');
            }):Package::select('id', 'name')->whereIn('id', [(int)$request_data->package_id])->get()->toArray(),
        ];
    }
}
