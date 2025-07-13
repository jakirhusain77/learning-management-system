<?php

namespace Modules\Notification\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Notification\Http\Resources\NotificationResource;
use Modules\Notification\Http\Traits\NotificationTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Entities\Tag;

class NotificationController extends Controller
{
    use NotificationTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return NotificationResource::collection(
            $this->notificationRepo->allWithSearch(
                ['*'],
                [
                    'category',
                    'tags.notificationTag',
                    'channel.notification_channel',
                    'course_notification.courses',
                    'batch_notification.batches',
                    'package_notification.packages'
                ],
                request()?->has('rows') ? request('rows') : 15
            )
        )->additional([
            'meta' => [
                'total_notification' => $this->notificationRepo->total_notification(),
                'total_pending_notification' => $this->notificationRepo->total_pending_notification(),
                'total_sent_notification' => $this->notificationRepo->total_sent_notification(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * Show the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

   public function show($id){
        $notification = Notification::find($id);

        $request_data = json_decode($notification->request_data);

      
        
        $notification->category = NotificationCategory::find($request_data->category_id);
        $notification->tags = NotificationTags::find($request_data->tag_id);
        $notification->channel = NotificationChannel::find($request_data->channel_id);
        $notification->radio = $request_data->radio;
        return apiResponse([
            'notification' => $notification,
            
        ], 'Success', 'success', 200);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

     public function update(Request $request, $id){
        $request->validate([
            'title' => 'required',
            'content' => 'required',
            'category_id' => 'required',
            'radio' => 'required',
            'scheduled_time' => 'required_if:radio,later',
        ]);
        
        $notification = Notification::find($id);
        $notification->title = $request->title;
        $notification->content = $request->content;
        $notification->category_id = $request->category_id;
        $notification->created_by = auth()->user()->id;
        $req = json_decode($notification->request_data);
        if(isset($req->student_id)){
            $request->merge(['student_id' => $req->student_id]);
        }
        if(isset($req->course_id)){
            $request->merge(['course_id' => $req->course_id]);
        }
        if(isset($req->batch_id)){
            $request->merge(['batch_id' => $req->batch_id]);
        }
        if(isset($req->package_id)){
            $request->merge(['package_id' => $req->package_id]);
        }
       
        $notification->request_data = json_encode($request->all());
        if ($request->radio == 'now') {
       
            $notification->scheduled_time = now();
        } else {
          
            $notification->scheduled_time = date(
                'Y-m-d H:i:s',
                strtotime($request->scheduled_time)
            );
        }
        $notification->save();


        $notification_id = $notification->id;

        NotificationTag::where('notification_id', $notification_id)->delete();
        ChannelNotification::where('notification_id', $notification_id)->delete();

        $notification_tag = new NotificationTag();
        $notification_tag->notification_id = $notification_id;
        $notification_tag->tag_id = $request->tag_id;
        $notification_tag->save();

        // table => 'channel_notification'
        $notification_channel = new ChannelNotification();
        $notification_channel->notification_id = $notification_id;
        $notification_channel->channel_id =
        $request->channel_id;
        $notification_channel->save();

        

        return apiResponse([], 'Notification Updated');

    }

    /**
     * Image upload
     */

    function image_upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'mimes:png,jpg,jpeg', 'max:10240'],
        ]);

        try {
            $file = $request->file('file');
            $filename =
                time() .
                uniqid('image', true) .
                '-' .
                $file->getClientOriginalExtension();

            $file->storeAs('uploads/text_editor', $filename, 's3');

            $imageLink = Storage::disk('s3')->url(
                "uploads/text_editor/{$filename}"
            );
            return apiResponse([
                'image_path' => $imageLink
            ], 'Success', 'success', 200);
        } catch (\Exception $e) {
            if (app()->bound('sentry')) {
                app('sentry')->captureException($e);
            }
            return apiResponse(
                [],
                'Please try after sometime. We are faceing problem',
                'error',
                422
            );
        }
    }
}
