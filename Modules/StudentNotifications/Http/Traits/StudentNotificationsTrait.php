<?php

namespace Modules\StudentNotifications\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\NotificationUser;
use Modules\StudentNotifications\Http\Resources\NotificationCommentsResource;
use Modules\StudentNotifications\Http\Resources\NotificationResource;
use Modules\StudentNotifications\Repositories\Interfaces\StudentNotificationsRepositoryInterface;
use PhpParser\Node\Stmt\Return_;

trait StudentNotificationsTrait
{
    private StudentNotificationsRepositoryInterface $studentNotificationsRepo;

    public function __construct(
        StudentNotificationsRepositoryInterface $studentNotificationsRepo
    ) {
        $this->studentNotificationsRepo = $studentNotificationsRepo;
    }

   

    public function markAsRead()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $update = 0;

        if(isset($input['id'])) {
            $update = $this->studentNotificationsRepo->markSingleAsRead(auth()->user()->id, $input['id']);
        } else {
            $update = $this->studentNotificationsRepo->markAllAsRead(auth()->user()->id);
        }

        if ($update) {
            return $update;
        } else {
            return false;
        }
    }

    public function storeComment()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $Notification = DB::transaction(function () use ($input) {
        
        $notificationComment = new NotificationComment;
        $notificationComment->notification_id = $input['notification_id'];
        $notificationComment->parent_id = $input['parent_id'];
        $notificationComment->comment = $input['comment'];
        $notificationComment->user_type = 'student';
        $notificationComment->created_by = auth()->user()->id; 
        $notificationComment->save();

       $comment_count = Notification::query()
                ->where('id',$input['notification_id'])
                ->first('new_comments');


        $update = Notification::query()
                    ->where('id', $input['notification_id'])
                    ->update(['new_comments' => $comment_count['new_comments']]);

        $update2 = NotificationUser::query()
                    ->where('notification_id', $input['notification_id'])
                    ->where('user_id', $input['notification_id'])
                    ->update(['new_comments' => $comment_count['new_comments'], 'read_at' => null]);
        
        return $notificationComment;        

        });

        return $Notification;      

    }

    public function getAllComments($notification_id,$parent_id = null)
    {
        $data = NotificationCommentsResource::collection($this->studentNotificationsRepo->getAllComments($notification_id,$parent_id));

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data,
        ];

        if(count($data)<=0){
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> null,
            ];
        }
        return $res;
    }

    public function getSubComments($notification_id,$parent_id = null)
    {
        $data = NotificationCommentsResource::collection($this->studentNotificationsRepo->getAllComments($notification_id,$parent_id));

        $res = $data;

        if(count($data)<=0){
            $res = [];
        }
        return $res;
    }

    public function getUnread()
    {
        $notification = Notification
            ::query()
            ->whereRelation(
                'user_notification',
                fn(Builder $builder) => $builder
                ->where(
                    'user_id',
                    auth('student')->user()->id
                )
                ->where(
                    'read_at',
                    null
                )
            )
            ->get();
        return [
            'data' => count($notification),
            'error' => null,
            'status' => 1
        ];
    }

    public function getUnreadDetails()
    {
        $notification = Notification
                    ::query()
                    ->whereRelation(
                        'user_notification',
                        fn(Builder $builder) => $builder
                        ->where(
                            'user_id',
                            auth('student')->user()->id
                        )
                        ->where(
                            'read_at',
                            null
                        )
                    )
                    ->get();
        if(count($notification) > 0){
            $final_array = [];
            foreach($notification as $value){
                $colour = NotificationCategory::where('id', $value->category_id)->first();
                $comments = NotificationComment::where('notification_id', $value->id)->count();
                $read_at = NotificationUser::where('notification_id', $value->id)->first();
                $tag = NotificationTag::where('notification_id', $value->id)->first();
                if($tag){
                    $not_tag = NotificationTags::where('id', $tag->tag_id)->first();
                } else{
                    $not_tag = '';
                }
                array_push($final_array, [
                    'id' => $value->id,
                    'title' => $value->title,
                    'content' => $value->content,
                    'colour' => $colour->colour,
                    'new_comments' => $comments,
                    'read_at' => $read_at->read_at,
                    'sent_at' => $value->sent_at,
                    'tagTitle' => $not_tag->title ?? null,
                ]);
            }
            return [
                'data' => $final_array,
                'error' => null,
                'status' => 1
            ];
        }

        return [
            'data' => [],
            'error' => null,
            'status' => 1
        ];
    }

    public function getTags()
    {
        $tags = NotificationTags
                ::query()
                ->get();
        if(count($tags) > 0){
            $final_array = [];
            foreach($tags as $value){
                array_push($final_array, $value->title);
            }
            return [
                'data' => $final_array,
                'error' => null,
                'status' => 1
            ];
        }
        return [
            'data' => [],
            'error' => null,
            'status' => 1
        ];
    }

    public function getAllNotification()
    {
        $data = Notification::query()
                ->whereRelation(
                    'user_notification',
                    fn(Builder $builder) => $builder
                    ->where(
                        'user_id',
                        auth('student')->user()->id
                    )
                )
                ->orderBy('id', 'DESC')
                ->get();
        if(count($data)>0){
            $final_array = [];
            foreach($data as $value){
                $category = NotificationCategory::where('id', $value->category_id)->first();
                array_push($final_array, [
                    'id' => $value->id,
                    'title' => $value->title,
                    'content' => $value->content,
                    'categoryTitle' => $category->title,
                    'category_id' => $value->category_id,
                    'colour' => $category->colour
                ]);
            }
            $result = [
                'noOfPage' => 1,
                'paginations' => 1,
                'records' => $final_array,
                'total_count' => 1
            ];
            return [
                'data' => $result,
                'error' => null,
                'status' => 1
            ];
        }
        return [
            'data' => [],
            'error' => null,
            'status' => 1
        ];
    }
}