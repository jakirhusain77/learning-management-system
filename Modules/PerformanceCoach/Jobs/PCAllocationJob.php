<?php

namespace Modules\PerformanceCoach\Jobs;

use App\Models\User;
use DB;
use Modules\Notification\Mail\CreateNotificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Log;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Entities\PackageNotification;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;

class PCAllocationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $pcId; // data from notification table
    public $studentId; // requested data
    public $user; // logged in suer

    public function __construct($pcId, $studentId, User $user)
    {
        $this->pcId = $pcId;
        $this->studentId = $studentId;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Redis::throttle('any_key')->allow(2)->every(1)->then(function () {
            
            $pcId = $this->pcId;
            $studentId = $this->studentId;
            $stDateCh = false;
            $endDateCh = false;

            if ($studentId) {
                foreach ($studentId as $key => $val) {
                    $stDateCh = false;
                    $endDateCh = false;
                    $update = false;
                    $pcChange = false;

                    $dateSt = Enrollment::where('student_id', $val)->where('status', Enrollment::ACTIVE)->where('enrollment_code_created_at', '!=', null)->where('enrollment_code_created_at', '!=', '0000-00-00 00:00:00')->orderBy('enrollment_code_created_at', 'ASC')->limit(1)->get();
                    $dateEnd = Enrollment::where('student_id', $val)->where('status', Enrollment::ACTIVE)->where('enrollment_code_created_at', '!=', null)->where('enrollment_code_created_at', '!=', '0000-00-00 00:00:00')->orderBy('enrollment_code_created_at', 'DESC')->limit(1)->get();

                    $count_student_pc_mapping = PerformanceCoachCallSchedule::where('student_id', $val)->where('status', PerformanceCoachCallSchedule::ACTIVE)->get();
                    if(count($count_student_pc_mapping) > 0){
                        $oldPcFetch = $count_student_pc_mapping[0]->performance_coach_id;
                        if($oldPcFetch != $pcId){
                            $pcChange = true;
                        }
                    }

                    if ($dateSt && $dateEnd) {
                        $count_student_pc_mapping = PerformanceCoachStudents::where('student_id', $val)->where('status', PerformanceCoachStudents::ACTIVE)->get();
                        if(count($count_student_pc_mapping)){
                            $fetchDetails = PerformanceCoachStudents::where('student_id', $val)->where('status', PerformanceCoachStudents::ACTIVE)->get();
                            $stDateCh = $fetchDetails[0]['first_batch_starting_date'] != date('Y-m-d', strtotime($dateSt[0]['enrollment_code_created_at'])) ? true : false;
                            $endDateCh = $fetchDetails[0]['longest_batch_end_date'] != date('Y-m-d', strtotime($dateEnd[0]['course_expiry_date'])) ? true : false;
                        }
                    }

                    if($pcChange) {
                        PerformanceCoachCallSchedule::where('performance_coach_id', $oldPcFetch)->where('student_id', $val)->update([
                            'status' => PerformanceCoachCallSchedule::DEACTIVE
                        ]);
                        $this->callSchedular($dateSt[0]['enrollment_code_created_at'], $dateEnd[0]['course_expiry_date'], $val, $pcId, $endDateCh);
                    } elseif ($stDateCh) {
                        PerformanceCoachCallSchedule::where('student_id', $val)->update([
                            'status' => PerformanceCoachCallSchedule::DEACTIVE,
                        ]);
                        $this->callSchedular($dateSt[0]['enrollment_code_created_at'], $dateEnd[0]['course_expiry_date'], $val, $pcId, $endDateCh);
                    } elseif ($endDateCh) {
                        $endDate = date('Y-m-d', strtotime($dateEnd[0]['course_expiry_date']));
                        PerformanceCoachCallSchedule::where('student_id', $val)->where('overdue_on', '>', $endDate)->update([
                            'status' => PerformanceCoachCallSchedule::DEACTIVE,
                        ]);
                        $this->callSchedular($dateSt[0]['enrollment_code_created_at'], $dateEnd[0]['course_expiry_date'], $val, $pcId, $endDateCh);
                    } elseif (!$update) {
                        $this->callSchedular($dateSt[0]['enrollment_code_created_at'], $dateEnd[0]['course_expiry_date'], $val, $pcId, $endDateCh);
                    }

                    $editIs = PerformanceCoachStudents::where('student_id', $val)->where('status', PerformanceCoachStudents::DEACTIVE)->update([
                        'status' => PerformanceCoachStudents::ACTIVE
                    ]);
                }
            }
            return true;
        }, function () {
            // Could not obtain lock; this job will be re-queued
            return $this->release(2);
        });
    }

    public function callSchedular($startDate, $endDate, $stuId, $pcId, $endDateCh)
    {
        $diff = strtotime($endDate) - strtotime($startDate) > 0 ? (strtotime($endDate) - strtotime($startDate)) / 86400 : null;

        if ($diff) {
            $this->countDate(1, $startDate, $endDate, $stuId, $pcId, $endDateCh);
        }
    }

    public function countDate($number, $stdate, $endDate, $stuId, $pcId, $endDateCh)
    {
        // $weeklyLimit = $this->config->item('weeklyLimit');
        $weeklyLimit = 3;
        if ($number <= $weeklyLimit) {
            if ($number == 1) {
                $stdate = date('Y-m-d', $this->findLastMonday($stdate));
            }
            $dueDate = date('Y-m-d', strtotime("+6 day", strtotime($stdate)));
            if ($dueDate < $endDate) {
                if ($endDateCh) {
                    // t($stdate,1);
                    $pccs = PerformanceCoachCallSchedule::where('student_id', $stuId)->where('due_on', $stdate)->where('status', PerformanceCoachCallSchedule::ACTIVE)->count();
                    if($pccs == 0){
                        $pccs = new PerformanceCoachCallSchedule();
                        $pccs->student_id = $stuId;
                        $pccs->performance_coach_id = $pcId;
                        $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                        $pccs->due_on = $stdate;
                        $pccs->overdue_on = $dueDate;
                        $pccs->save();
                    }
                    $stdate = $dueDate;
                } else {
                    $pccs = new PerformanceCoachCallSchedule();
                    $pccs->student_id = $stuId;
                    $pccs->performance_coach_id = $pcId;
                    $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                    $pccs->due_on = $stdate;
                    $pccs->overdue_on = $dueDate;
                    $pccs->save();

                    $stdate = $dueDate;
                }
                $this->countDate($number + 1, date('Y-m-d', strtotime("+1 day", strtotime($stdate))), $endDate, $stuId, $pcId, $endDateCh);
            } else {
                $pccs = new PerformanceCoachCallSchedule();
                $pccs->student_id = $stuId;
                $pccs->performance_coach_id = $pcId;
                $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                $pccs->due_on = $stdate;
                $pccs->overdue_on = $dueDate;
                $pccs->save();

                return true;
            }
        } elseif ($number > $weeklyLimit) {
            $dueDate = date('Y-m-d', strtotime("+29 day", strtotime($stdate)));
            if ($dueDate < $endDate) {
                if ($endDateCh) {
                    // t($stdate,1);
                    $pccs = PerformanceCoachCallSchedule::where('student_id', $stuId)->where('due_on', $stdate)->where('status', PerformanceCoachCallSchedule::ACTIVE)->count();
                    if ($pccs == 0) {
                        $pccs = new PerformanceCoachCallSchedule();
                        $pccs->student_id = $stuId;
                        $pccs->performance_coach_id = $pcId;
                        $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
                        $pccs->due_on = $stdate;
                        $pccs->overdue_on = $dueDate;
                        $pccs->save();
                    }
                    $stdate = $dueDate;
                } else {
                    $pccs = new PerformanceCoachCallSchedule();
                    $pccs->student_id = $stuId;
                    $pccs->performance_coach_id = $pcId;
                    $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
                    $pccs->due_on = $stdate;
                    $pccs->overdue_on = $dueDate;
                    $pccs->save();

                    $stdate = $dueDate;
                }
                $this->countDate($number + 1, date('Y-m-d', strtotime("+1 day", strtotime($stdate))), $endDate, $stuId, $pcId, $endDateCh);
            } else {
                $pccs = new PerformanceCoachCallSchedule();
                $pccs->student_id = $stuId;
                $pccs->performance_coach_id = $pcId;
                $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
                $pccs->due_on = $stdate;
                $pccs->overdue_on = $dueDate;
                $pccs->save();

                return true;
            }
        }
    }

    public function findLastMonday($stdate)
    {
        if (!is_numeric($stdate))
            $date = strtotime($stdate);
        if (date('w', $date) == 1)
            return $date;
        else
            return strtotime(
                'last monday',
                $date
            );
    }
}
