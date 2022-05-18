<?php

namespace Modules\StudentNotifications\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\Assignment\Entities\Assignment;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Notification\Entities\NotificationUser;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentMyCourses\Repositories\Interfaces\StudentMyCoursesRepositoryInterface;
use Modules\StudentNotifications\Repositories\Interfaces\StudentNotificationsRepositoryInterface;

class StudentNotificationsRepository extends BaseRepository implements
StudentNotificationsRepositoryInterface
{
    private NotificationUser $notificationUserModel;

    public function __construct(
        NotificationUser $notificationUserModel
    ) {
        $this->notificationUserModel = $notificationUserModel;
    }

    /**
     * @param $student_id
     * @param $assignment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function markSingleAsRead(
        $student_id,
        $notification_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed{
       return $this->notificationUserModel::query()
                ->where('user_id',$student_id)
                ->where('notification_id',$notification_id)
                ->update([
                    'read_at' => date('Y-m-d H:i:s', time()),
                    'new_comments'=>0,
                ]);
    }


    /**
     * @param $student_id
     * @param $assignment_id
     * @param array $columns
     * @param array $relations
     * @return mixed
     */
    public function markAllAsRead(
        $student_id,
        array $columns = ['*'],
        array $relations = []
    ): mixed{
        return $this->notificationUserModel::query()
                ->where('user_id',$student_id)
                ->update([
                    'read_at' => date('Y-m-d H:i:s', time()),
                    'new_comments'=>0,
                ]);
    }

    
}
