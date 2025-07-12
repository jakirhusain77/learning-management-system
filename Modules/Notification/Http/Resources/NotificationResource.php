<?php

namespace Modules\Notification\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Entities\BatchNotification;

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
            'tags' => $this->tags == null || $this->tags->isEmpty() ? $this->tags->map(function ($tag) {
                return $tag->notificationTag->only('id', 'title');
            }) : NotificationTag::whereIn('id', $this->request->tag_id)->map(function ($tag) {
                return $tag->notificationTag->only('id', 'title');
            }),
            'channel' => $this->channel == null || $this->channel->isEmpty() ? $this->channel->map(function ($nc) {
                return $nc->notification_channel->only('id', 'title');
            }) : NotificationChannel::where('id', $this->request->channel_id)->map(function ($nc) {
                return $nc->notification_channel->only('id', 'title');
            }),
            'course_notification' => $this->course_notification == null || $this->course_notification->isEmpty() ? $this->course_notification->map(function ($cn) {
                return $cn->courses->only('id', 'course_name');
            }) : CourseNotification::whereIn('id', $this->request->course_id)->map(function ($cn) {
                return $cn->courses->only('id', 'course_name');
            }),
            'batch_notification' => $this->batch_notification == null || $this->batch_notification->isEmpty() ? $this->batch_notification->map(function ($bn) {
                return $bn->batches->only('id', 'batch_date');
            }) : BatchNotification::whereIn('id', $this->request->batch_id)->map(function ($bn) {
                return $bn->batches->only('id', 'batch_date');
            }),
            'package_notification' => $this->package_notification == null || $this->package_notification->isEmpty() ? $this->package_notification->map(function ($pn) {
                return $pn->packages->only('id', 'name');
            }) : PackageNotification::whereIn('id', $this->request->package_id)->map(function ($pn) {
                return $pn->packages->only('id', 'name');
            }),
        ];
    }
}
