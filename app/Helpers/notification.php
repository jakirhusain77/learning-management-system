<?php

use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationTag;

if(!function_exists('create_notification')){

    /**
     * @param string $title
     * @param string $content
     * @return array
     */
    function create_notification(
        string $title,
        string $content
    )
    {
        // return [
        //     'title' => $title,
        //     'content' => $content,
        //     'created_by' => auth()->user()->id,
        //     'category_id' => 1,
        //     'sent_at' => now(),
        // ];
        // table => 'notification'
        $notification = new Notification();
        $notification->title = $title;
        $notification->content = $content;
        $notification->category_id = 1;
        $notification->created_by = auth()->user()->id;
        $notification->sent_at = now();
        $notification->save();

        $notification_id = $notification->id;

        // table => 'notification_tag'
        $notification_tag = new NotificationTag();
        $notification_tag->notification_id = $notification_id;
        $notification_tag->tag_id = 1;
        $notification_tag->save();

        // table => 'channel_notification'
        $notification_channel = new ChannelNotification();
        $notification_channel->notification_id = $notification_id;
        $notification_channel->channel_id = 1;
        $notification_channel->save();

        // for($i=0;$i<count($result['student_id']);$i++){
        //     // table => 'notification_user'
        //     $notification_user = new NotificationUser();
        //     $notification_user->notification_id = $notification_id;
        //     $notification_user->user_id = $result['student_id'][$i];
        //     $notification_user->save();
        // }

        // return apiResponse([], 'Notification Created');
    }
}
