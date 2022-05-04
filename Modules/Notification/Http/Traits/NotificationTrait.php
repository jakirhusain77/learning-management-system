<?php

namespace Modules\Notification\Http\Traits;

use Modules\Notification\Jobs\CreateNotificationForAll;
use App\Mail\NotificationMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Log;
use Illuminate\Support\Facades\Mail;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Http\Resources\StudentNotificationResource;
use Modules\Notification\Mail\CreateNotificationMail;
use Modules\Student\Entities\Student;
use Modules\Notification\Http\Requests\StoreNotificationRequest;

trait NotificationTrait{
    
    private NotificationRepositoryInterface $notificationRepo;

    public function __construct(
        NotificationRepositoryInterface $notificationRepo,
    ) {
        $this->notificationRepo = $notificationRepo;
    }

    public function create_notification_for_specific_range(StoreNotificationRequest $request)
    {
        $result = [
            'student_id' => explode(",",$request->student_id[0])
        ];
        // return count($result['student_id']);

        // table => 'notification'
        $notification = new Notification();
        $notification->title = $request->title;
        $notification->content = $request->content;
        $notification->category_id = $request->category_id;
        $notification->created_by = auth()->user()->id;
        if($request->radio == 'now'){
            $notification->sent_at = now();
        } else{
            $notification->scheduled_time = now();
        }
        $notification->save();

        $notification_id = $notification->id;

        // table => 'notification_tag'
        $notification_tag = new NotificationTag();
        $notification_tag->notification_id = $notification_id;
        $notification_tag->tag_id = $request->tag_id;
        $notification_tag->save();

        // table => 'channel_notification'
        $notification_channel = new ChannelNotification();
        $notification_channel->notification_id = $notification_id;
        $notification_channel->channel_id = $request->channel_id;
        $notification_channel->save();

        for($i=0;$i<count($result['student_id']);$i++){
            // table => 'notification_user'
            $notification_user = new NotificationUser();
            $notification_user->notification_id = $notification_id;
            $notification_user->user_id = $result['student_id'][$i];
            $notification_user->save();
        }

        return apiResponse([], 'Notification Created');

    }


     /**
     * @return AnonymousResourceCollection
     */
    public function create_notification_for_all(StoreNotificationRequest $request)
    {
        $data = $request->all();

        $result = StudentNotificationResource::collection(
            $this->notificationRepo->allStudentWithSearch()
        );
        
        

        // for ($i=0; $i<count($result); $i++) { 

            // $student = Student::findOrFail( $result[$i]->id ); 
            if(count($result) > 0){
                CreateNotificationForAll::dispatch($result, $data, auth()->user());   
            } else{
                return apiResponse([], 'No Record Found');
            }
        // }
        return apiResponse([], 'Creating Notification');

    }

    public function comments_get($notification_id)
    {
        $notification = NotificationComment::where('notification_id', $notification_id)->where('parent_id', 4)->get();
        // foreach($notification as $not){
        //     $notification_child_comment = NotificationComment::where('notification_id', $notification_id)->where('parent_id', $not->id)->get();
        //     // return $notification_child_comment;
        // }
        return $notification;
    }

    public function comments_post($notification_id, Request $request)
    {


        $notification_comment = new NotificationComment();
        $notification_comment->notification_id = $notification_id;
        $notification_comment->parent_id = $request->parent_id ? $request->parent_id : NULL;
        $notification_comment->comment = $request->comment;
        $notification_comment->created_by = auth()->user()->id;
        $notification_comment->save();

        Mail::to('example@lawsikho.in')->queue(new CreateNotificationMail($request->comment));

        return apiResponse([], 'Comment Created');
    }
}