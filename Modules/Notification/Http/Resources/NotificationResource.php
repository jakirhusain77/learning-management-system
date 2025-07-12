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
        $tag = null;
        if($this->tags !== null && !$this->tags->isEmpty()){
            $tag = $this->tags->map(function ($tag) {
                return $tag->notificationTag->only('id', 'title');
            });
        }else{
            if(isset($this->request->tag_id)){
                $tag = NotificationTags::whereIn('id', $this->request->tag_id)->map(function ($tag) {
                    return $tag->notificationTag->only('id', 'title');
                });
            }else {
                      $tag = null;
            }
        }
        $channel = null;
        if($this->channel !== null && !$this->channel->isEmpty()){
            $channel = $this->channel->map(function ($channel) {
                return $channel->notificationChannel->only('id', 'title');
            });
        }else{
            if(isset($this->request->channel_id)){
                $channel = ChannelNotification::where('id', $this->request->channel_id)->map(function ($channel) {
                    return $channel->notificationChannel->only('id', 'title');
                });
            }else {
                $channel = null;
            }
        }
        $course = null;
        if($this->course_notification !== null && !$this->course_notification->isEmpty()){
            $course = $this->course_notification->map(function ($course) {
                return $course->courses->only('id', 'course_name');
            });
        }else{
            if(isset($this->request->course_id)){
                $course = Course::whereIn('id', $this->request->course_id)->map(function ($course) {
                    return $course->courses->only('id', 'course_name');
                });
            }else {
                $course = null;
            }
        }
        $batch = null;
        if($this->batch_notification !== null && !$this->batch_notification->isEmpty()){
            $batch = $this->batch_notification->map(function ($batch) {
                return $batch->batches->only('id', 'batch_date');
            });
        }else{
            if(isset($this->request->batch_id)){
                $batch = CourseBatch::whereIn('id', $this->request->batch_id)->map(function ($batch) {
                    return $batch->batches->only('id', 'batch_date');
                });
            }else {
                $batch = null;
            }
        }
        $package = null;
        if($this->package_notification !== null && !$this->package_notification->isEmpty()){
            $package = $this->package_notification->map(function ($package) {
                return $package->packages->only('id', 'name');
            });
        }else{
            if(isset($this->request->package_id)){
                $package = Package::whereIn('id', $this->request->package_id)->map(function ($package) {
                    return $package->packages->only('id', 'name');
                });
            }else {
                $package = null;
            }
        }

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
            'tags' => $tag,
            'channel' => $channel,
            'course_notification' => $course,
            'batch_notification' => $batch,
            'package_notification' => $package,
        ];
    }
}
