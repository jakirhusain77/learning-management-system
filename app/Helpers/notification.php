<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Notification\Jobs\CreateNotificationForAllForClass;
use Modules\Student\Entities\Student;

if (!function_exists('create_notification')) {
    /**
     * @param string $title
     * @param string $content
     * @param $class_id
     * @param User $user
     * @return void
     */
    function create_notification(
        string $title,
        string $content,
        $class_id,
        User $user
    ): void {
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
        CreateNotificationForAllForClass::dispatch(
            $student_details,
            $data,
            $user
        );
    }
}
