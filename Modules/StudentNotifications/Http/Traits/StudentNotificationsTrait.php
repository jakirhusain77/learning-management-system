<?php

namespace Modules\StudentNotifications\Http\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationUser;
use Modules\StudentNotifications\Http\Resources\NotificationCommentsResource;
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
}