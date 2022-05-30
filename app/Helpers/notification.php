<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Jobs\CreateNotificationForAll;
use Modules\Student\Entities\Student;

if(!function_exists('create_notification')){

    /**
     * @param string $title
     * @param string $content
     * @return array
     */
    function create_notification(
        string $title,
        string $content,
        $class_id,
        User $user
    )
    {
        $student_details = Student::query()
                        ->whereRelation('classParticipants',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classOccurranceDate',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'classes',                            
                                    'id',
                                    $class_id
                                )
                            )
                        )
                        ->get(['id','full_name','email']);

        // Create Notification
        $data['title'] = $title;
        $data['content'] = $content;
        $data['category_id'] = 1;
        $data['radio'] = 'now';
        $data['tag_id'] = 1;
        $data['channel_id'] = 1;
        $anotherJob = CreateNotificationForAll::dispatch($student_details, $data, $user);   
        // dump($anotherJob);
        // // return [
        // //     'title' => $title,
        // //     'content' => $content,
        // //     'created_by' => auth()->user()->id,
        // //     'category_id' => 1,
        // //     'sent_at' => now(),
        // // ];
        // // table => 'notification'
        // $notification = new Notification();
        // $notification->title = $title;
        // $notification->content = $content;
        // $notification->category_id = 1;
        // $notification->created_by = auth()->user()->id;
        // $notification->sent_at = now();
        // $notification->save();

        // $notification_id = $notification->id;

        // // table => 'notification_tag'
        // $notification_tag = new NotificationTag();
        // $notification_tag->notification_id = $notification_id;
        // $notification_tag->tag_id = 1;
        // $notification_tag->save();

        // // table => 'channel_notification'
        // $notification_channel = new ChannelNotification();
        // $notification_channel->notification_id = $notification_id;
        // $notification_channel->channel_id = 1;
        // $notification_channel->save();

        // // for($i=0;$i<count($result['student_id']);$i++){
        // //     // table => 'notification_user'
        // //     $notification_user = new NotificationUser();
        // //     $notification_user->notification_id = $notification_id;
        // //     $notification_user->user_id = $result['student_id'][$i];
        // //     $notification_user->save();
        // // }

        // // return apiResponse([], 'Notification Created');
    }
}
