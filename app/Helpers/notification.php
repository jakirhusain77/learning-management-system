<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Notification\Jobs\CreateNotificationForAll;
use Modules\Student\Entities\Student;

if (!function_exists('create_notification')) {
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
    ) {
        $student_details = Student::query()
            ->whereRelation(
                'classParticipants',
                fn(Builder $builder) => $builder->whereRelation(
                    'classes',
                    'id',
                    $class_id
                )
            )
            ->get(['id', 'full_name', 'email']);

        // Create Notification
        $data['title'] = $title;
        $data['content'] = $content;
        $data['category_id'] = 1;
        $data['radio'] = 'now';
        $data['tag_id'] = 1;
        $data['channel_id'] = 1;
        $anotherJob = CreateNotificationForAll::dispatch(
            $student_details,
            $data,
            $user
        );
    }
}
