<?php

namespace Modules\StudentNotifications\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Mail;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\Notification\Jobs\CreateNotificationComment;
use Modules\Notification\Jobs\CreateNotificationCommentStudent;
use Modules\Notification\Mail\CreateNotificationCommentMail;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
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
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> null,
            ];
        } else {
            $res = [
                'status' => 1,
                'data' => [],
                'error'=> null,
            ];
        }
        return $res;
    }

    public function storeComment()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $Notification = DB::transaction(function () use ($input) {
        
        $notificationComment = new NotificationComment;
        $notificationComment->notification_id = $input['notification_id'];
        $notificationComment->parent_id = $input['parent_id'];
        $notificationComment->comment = $input['comment'];
        $notificationComment->created_by = auth()->user()->id; 
        $notificationComment->user_type = NotificationComment::USER_TYPE_2; 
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

        // send mail to the correspond users
        // $users = NotificationComment::where('notification_id', $input['notification_id'])->groupBy('created_by')->get();
        
        // if(count($users)>0){
        //     foreach($users as $val){
        //         $email = Student::where('id', $val->created_by)->first();
        //         $data['title'] = "New Comment Added";
        //         $data['content'] = $input['comment'];
        //         $data['user_name'] = auth()->user()->full_name;
        //         Mail::to($email->email)->queue(new CreateNotificationCommentMail($data));
        //     }
        // }

        $data = $input;

        CreateNotificationCommentStudent::dispatch($data['notification_id'], $data, auth()->user());   

        $commentResponse = [
            'data' => $notificationComment->id,
            'error' => null,
            'status' => 1
        ];
        return $commentResponse;
        
        // return $notificationComment;        

        });

        return $Notification;      

    }

    public function getAllComments($notification_id,$parent_id = null)
    {
        $data = NotificationCommentsResource::collection($this->studentNotificationsRepo->getAllComments($notification_id,$parent_id));

        // mark as read
        $update = $this->studentNotificationsRepo->markSingleAsRead(auth()->user()->id, $notification_id);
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
                    'id'            => $value->id,
                    'title'         => $value->title,
                    'content'       => $value->content,
                    'colour'        => $colour->colour,
                    'new_comments'  => $comments,
                    'read_at'       => $read_at->read_at,
                    'sent_at'       => $value->sent_at,
                    'tagTitle'      => $not_tag->title ?? null,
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
        $total_result_per_page = 20; // static data per page (might change one day)
        if(!is_null(request('pagenum'))){
            $count = (request('pagenum') * $total_result_per_page) - $total_result_per_page;
            $offset = $count;
        } else{
            $offset = 0;
        }
        $data = Notification::query()
                ->whereRelation(
                    'user_notification',
                    fn(Builder $builder) => $builder
                    ->where(
                        'user_id',
                        auth('student')->user()->id
                    )
                )
                ->when(
                    !is_null(request('tagVal')),
                    fn(Builder $builder) => $builder->whereRelation(
                        'tags',
                        fn(Builder $builder) => $builder
                        ->whereRelation(
                            'notificationTags',
                            fn(Builder $builder) => $builder
                            ->whereIn('title', explode(",",request('tagVal')))
                        )
                    )
                )
                ->when(
                    !is_null(request('searchVal')),
                    fn(Builder $builder) => $builder->where(
                        'title',
                        'like',
                        '%' . request('searchVal') . '%'
                    )
                )
                ->orderBy('id', 'DESC')
                ->offset($offset)
                ->limit($total_result_per_page)
                ->get();
        $count_query = Notification::query()
                ->whereRelation(
                    'user_notification',
                    fn(Builder $builder) => $builder
                    ->where(
                        'user_id',
                        auth('student')->user()->id
                    )
                )
                ->when(
                    !is_null(request('tagVal')),
                    fn(Builder $builder) => $builder->whereRelation(
                        'tags',
                        fn(Builder $builder) => $builder
                        ->whereRelation(
                            'notificationTags',
                            fn(Builder $builder) => $builder
                            ->whereIn('title', explode(",",request('tagVal')))
                        )
                    )
                )
                ->when(
                    !is_null(request('searchVal')),
                    fn(Builder $builder) => $builder->where(
                        'title',
                        'like',
                        '%' . request('searchVal') . '%'
                    )
                )
                ->orderBy('id', 'DESC')
                ->count();
        if(count($data)>0){
            $final_array = [];
            foreach($data as $value){
                $category = NotificationCategory::where('id', $value->category_id)->first();
                $read_at = NotificationUser::where('notification_id', $value->id)->first();
                if(!is_null($read_at->read_at)){
                    $colour = '';
                } else{
                    $colour = $category->colour;
                }
                // tag
                $tag = NotificationTag::where('notification_id', $value->id)->first();
                if($tag){
                    $not_tag = NotificationTags::where('id', $tag->tag_id)->first();
                } else{
                    $not_tag = '';
                }
                // package
                $pac = PackageNotification::where('notification_id', $value->id)->first();
                if($pac){
                    $not_pac = Package::where('id', $pac->package_id)->first();
                } else{
                    $not_pac = '';
                }
                // batch
                $bat = BatchNotification::where('notification_id', $value->id)->first();
                if($bat){
                    $not_bat = CourseBatch::where('id', $bat->batch_id)->first();
                } else{
                    $not_bat = '';
                }
                // course
                $cou = CourseNotification::where('notification_id', $value->id)->first();
                if($cou){
                    $not_cou = Course::where('id', $cou->course_id)->first();
                } else{
                    $not_cou = '';
                }
                array_push($final_array, [
                    'id'                => $value->id,
                    'title'             => $value->title,
                    'content'           => $value->content,
                    'categoryTitle'     => $category->title,
                    'category_id'       => $value->category_id,
                    'colour'            => $colour,
                    'batch_id'          => $not_bat->id ?? null,
                    'course_id'         => $not_cou->id ?? null,
                    'created_at'        => date('Y-m-d H:i:s', strtotime($value->created_at)),
                    'created_by'        => $value->created_by,
                    'new_comments'      => $value->new_comments,
                    'package_id'        => $not_pac->id ?? null,
                    'read_at'           => $read_at->read_at,
                    'scheduled_time'    => $value->scheduled_time,
                    'sent_at'           => $value->sent_at,
                    'start_date'        => null,
                    'tagTitle'          => $not_tag->title ?? null,
                    'updated_at'        => $value->updated_at ? date('Y-m-d H:i:s', strtotime($value->updated_at)) : null
                ]);
            }
            
            $result = [
                'noOfPage' => ceil(count($data) / $total_result_per_page),
                'paginations' => null,
                'records' => $final_array,
                // 'total_count' => count($data)
                'total_count' => $count_query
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