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
        $tag = null;
        
        if( !$this->tags->isEmpty()){
           
            $tag = $this->tags->map(function ($tag) {
                return $tag->notificationTag ? $tag->notificationTag->only('id', 'title') : null;
            })->filter()->values();
        }else{
            if(isset($request_data->tag_id)){
              
                $tag = NotificationTags::select('id', 'title')->whereIn('id', [(int)$request_data->tag_id])->get()->toArray();
            }else {
                      $tag = [];
            }
        }

     
        $channel = null;
        if(!$this->channel->isEmpty()){
            $channel = $this->channel->map(function ($channel) {
                return $channel->notificationChannel ? $channel->notificationChannel->only('id', 'title') : null;
            })->filter()->values();
        }else{
            if(isset($request_data->channel_id)){
                $channel = NotificationChannel::select('id', 'title')->whereIn('id', [(int)$request_data->channel_id])->get()->toArray();
            }else {
                $channel = [];
            }
        }
        $course = null;
        if(!$this->course_notification->isEmpty()){
            $course = $this->course_notification->map(function ($course) {
                return $course->courses ? $course->courses->only('id', 'course_name') : null;
            })->filter()->values();
        }else{
            if(isset($request_data->course_id)){
                // Handle array of course IDs
                $course_ids = is_array($request_data->course_id) ? $request_data->course_id : [$request_data->course_id];
                $course = Course::select('id', 'course_name')->whereIn('id', array_map('intval', $course_ids))->get()->toArray();
            }else {
                $course = [];
            }
        }
        $batch = null;
        if(!$this->batch_notification->isEmpty()){
            $batch = $this->batch_notification->map(function ($batch) {
                return $batch->batches ? $batch->batches->only('id', 'batch_date') : null;
            })->filter()->values();
        }else{
            if(isset($request_data->batch_id)){
                // Handle array of batch IDs
                $batch_ids = is_array($request_data->batch_id) ? $request_data->batch_id : [$request_data->batch_id];
                $batch = CourseBatch::select('id', 'batch_date')->whereIn('id', array_map('intval', $batch_ids))->get()->toArray();
            }else {
                $batch = [];
            }
        }
        $package = null;
        if(!$this->package_notification->isEmpty()){
            $package = $this->package_notification->map(function ($package) {
                return $package->packages ? $package->packages->only('id', 'name') : null;
            })->filter()->values();
        }else{
            if(isset($request_data->package_id)){
                // Handle array of package IDs
                $package_ids = is_array($request_data->package_id) ? $request_data->package_id : [$request_data->package_id];
                $package = Package::select('id', 'name')->whereIn('id', array_map('intval', $package_ids))->get()->toArray();
            }else {
                $package = [];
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
            'category' => $this->category ? $this->category->only('title') : (isset($request_data->category_id) ? NotificationCategory::find($request_data->category_id)->only('title') : null),
            'tags' => $tag,
            'channel' =>$channel,
            'course_notification' => $course,
            'batch_notification' => $batch,
            'package_notification' => $package,
        ];
    }
}
