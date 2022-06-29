<?php

namespace Modules\Notification\Http\Traits;

use Modules\Notification\Jobs\CreateNotificationForAll;
use App\Mail\NotificationMail;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Log;
use Illuminate\Support\Facades\Mail;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Http\Resources\StudentNotificationResource;
use Modules\Notification\Mail\CreateNotificationMail;
use Modules\Student\Entities\Student;
use Modules\Notification\Http\Requests\StoreNotificationRequest;
use Modules\Notification\Http\Resources\CommentResource;
use Modules\Notification\Mail\CreateNotificationCommentMail;

trait NotificationTrait{
    
    private NotificationRepositoryInterface $notificationRepo;

    public function __construct(
        NotificationRepositoryInterface $notificationRepo,
    ) {
        $this->notificationRepo = $notificationRepo;
    }

    public function create_notification_for_specific_range(StoreNotificationRequest $request)
    {
        $result = $request->student_id;

        DB::transaction(function () use ($request, $result){
            // table => 'notification'
            $notification = new Notification();
            $notification->title = $request->title;
            $notification->content = $request->content;
            $notification->category_id = $request->category_id;
            $notification->created_by = auth()->user()->id;
            if($request->radio == 'now'){
                $notification->sent_at = now();
                $notification->scheduled_time = now();
            } else{
                $notification->scheduled_time = date('Y-m-d H:i:s',strtotime($request->scheduled_time));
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

            for($i=0;$i<count($result);$i++){
                // table => 'notification_user'
                $notification_user = new NotificationUser();
                $notification_user->notification_id = $notification_id;
                $notification_user->user_id = $result[$i];
                $notification_user->save();

                $data['title'] = $request->title;
                $data['content'] = $request->content;
                $username = Student::where('id', $result[$i])->first();
                $data['user_name'] = $username->full_name;
                Mail::to($username->email)->queue(new CreateNotificationMail(data: $data));
            }

            if(isset($request->course_id)){
                $course_id = explode(",",$request->course_id[0]);
                for($j=0;$j<count($course_id);$j++){
                    // table => 'course_notification'
                    $course_notification = new CourseNotification();
                    $course_notification->notification_id = $notification_id;
                    $course_notification->course_id = $course_id[$j];
                    $course_notification->save();
                }
            }

            if(isset($request->batch_id)){
                $batch_id = explode(",",$request->batch_id[0]);
                for($j=0;$j<count($batch_id);$j++){
                    // table => 'batch_notification'
                    $batch_notification = new BatchNotification();
                    $batch_notification->notification_id = $notification_id;
                    $batch_notification->batch_id = $batch_id[$j];
                    $batch_notification->save();
                }
            }

            if(isset($request->package_id)){
                $package_id = explode(",",$request->package_id[0]);
                for($j=0;$j<count($package_id);$j++){
                    // table => 'package_notification'
                    $package_notification = new PackageNotification();
                    $package_notification->notification_id = $notification_id;
                    $package_notification->package_id = $package_id[$j];
                    $package_notification->save();
                }
            }
        });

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

    public function update(StoreNotificationRequest $request, Notification $notification)
    {
        // return $notification;
        DB::transaction(function () use ($request,$notification){
            // $n_id = $request->notification_id;
            // // table => 'notification'
            // $notification = Notification::find($n_id);

            $notification->title = $request->title;
            $notification->content = $request->content;
            $notification->category_id = $request->category_id;
            $notification->updated_by = auth()->user()->id;
            if($request->radio == 'now'){
                $notification->sent_at = now();
                $notification->scheduled_time = now();
            } else{
                $notification->scheduled_time = $request->scheduled_time;
            }
            $notification->save();

            $nt_id = NotificationTag::where('notification_id', $notification->id)->first('id');
            // table => 'notification_tag'
            $notification_tag = NotificationTag::find($nt_id->id);
            $notification_tag->notification_id = $notification->id;
            $notification_tag->tag_id = $request->tag_id;
            $notification_tag->save();

            $cn_id = ChannelNotification::where('notification_id', $notification->id)->first('id');
            // table => 'channel_notification'
            $notification_channel = ChannelNotification::find($cn_id->id);
            $notification_channel->notification_id = $notification->id;
            $notification_channel->channel_id = $request->channel_id;
            $notification_channel->save();
        });

        return apiResponse([], 'Notification Updated');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function comments_get($notification_id, $parent_id = null)
    {
        $comment = CommentResource::collection(
            $this->notificationRepo->comment_get($notification_id, $parent_id)
        );
        $notification = Notification::where('id', $notification_id)->first();
        $final_result = [];
        if($notification){
            array_push($final_result, [
                'id' => $notification->id,
                'title' => $notification->title,
                'content' => $notification->content,
                'category_id' => $notification->category_id,
                'scheduled_time' => $notification->scheduled_time,
                'sent_at' => $notification->sent_at,
                'new_comments' => $notification->new_comments,
                'created_by' => $notification->created_by,
                'updated_by' => $notification->updated_by,
                'comments' => $comment
            ]);
        }
        return $final_result;
        // foreach($notification as $not){
        //     $notification_child_comment = NotificationComment::where('notification_id', $notification_id)->where('parent_id', $not->id)->get();
        //     // return $notification_child_comment;
        // }
        // return $notification;
    }

    public function getSubComments($notification_id,$parent_id = null)
    {
        $data = CommentResource::collection($this->notificationRepo->comment_get($notification_id,$parent_id));

        $res = $data;

        if(count($data)<=0){
            $res = [];
        }
        return $res;
    }

    public function comments_post($notification_id, Request $request)
    {


        $notification_comment = new NotificationComment();
        $notification_comment->notification_id = $notification_id;
        $notification_comment->parent_id = $request->parent_id ? $request->parent_id : NULL;
        $notification_comment->comment = $request->comment;
        $notification_comment->created_by = auth()->user()->id;
        $notification_comment->user_type = NotificationComment::USER_TYPE_1;
        $notification_comment->save();

        // send mail to the correspond users
        $users = NotificationComment::where('notification_id', $notification_id)->where('user_type', NotificationComment::USER_TYPE_2)->groupBy('created_by')->get();
        
        if(count($users)>0){
            foreach($users as $val){
                $email = Student::where('id', $val->created_by)->first();
                $data['title'] = "New Comment Added";
                $data['content'] = $request->comment;
                $data['user_name'] = auth()->user()->full_name;
                Mail::to($email->email)->queue(new CreateNotificationCommentMail($data));
            }
        }


        return apiResponse([], 'Comment Created');
    }

    

    /**
     * @param DeactivateMultipleRequest $request
     * @return JsonResponse
     */
    public function delete_comment(
        Request $request
    ): JsonResponse {
        NotificationComment::find($request->comment_id)->delete();
        NotificationComment::where('parent_id', $request->comment_id)->delete();
        return apiResponse([], 'Comment deleted successfully');
    }

    /**
     * @return JsonResponse
     */
    public function search_category(): JsonResponse
    {
        $data = $this->notificationRepo->searchCategories();
        if (!is_null(request('except'))) {
            $rejected = $data->reject(function ($item) {
                return $item['id'] == request('except');
            });
            return apiResponse($rejected->values()->all());
        }
        return apiResponse($data);
    }

    /**
     * @return JsonResponse
     */
    public function tags(): JsonResponse
    {
        $data = $this->notificationRepo->searchTags();
        if (!is_null(request('except'))) {
            $rejected = $data->reject(function ($item) {
                return $item['id'] == request('except');
            });
            return apiResponse($rejected->values()->all());
        }
        return apiResponse($data);
    }

    /**
     * @return JsonResponse
     */
    public function searchCategoriesWithArray(): JsonResponse
    {
        return apiResponse($this->notificationRepo->searchCategoriesWithArray());
    }
}