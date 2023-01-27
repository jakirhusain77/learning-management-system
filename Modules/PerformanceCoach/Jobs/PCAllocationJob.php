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
use Modules\Enrollment\Notifications\EnrollmentCsvCompletedNotification;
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
use Modules\PerformanceCoach\Http\Notifications\PerformanceCoachAllocation;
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
        $pcId = $this->pcId;
        $studentId = $this->studentId;
        $stDateCh = false;
        $endDateCh = false;

        if ($studentId) {
            foreach ($studentId as $key => $val) {
                $student = Student::where('id', $val)->first();

                // CHECK IF THE STUDENT HAS ENROLLMENT
                $enrollmentAssociatedWithStudent = Enrollment::where('student_id', $val)->first();
                if($enrollmentAssociatedWithStudent){
                    // CHECK IF SAME STUDENT ALLOCATE WITH SAME PC & STATUS IS ACTIVE
                    $pc_students = PerformanceCoachStudents::where('student_id', $val)->where('performance_coach_id', $pcId)->where('status', PerformanceCoachStudents::ACTIVE)->first();
                    if($pc_students){
                        $this->user->notifyNow(
                            new PerformanceCoachAllocation($student->full_name . " already associated with this pc", $this->user)
                        );
                    } else{
                        // CHECK IF SAME STUDENT ALREADY ALLOCATED & STATUS IS ACTIVE
                        $pc_students = PerformanceCoachStudents::where('student_id', $val)->where('status', PerformanceCoachStudents::ACTIVE)->first();
                        if($pc_students){
                            // REALLOCATE
                            $check_associated_call = PerformanceCoachCallSchedule::where('student_id', $val)->whereNotNull('call_initiated_on')->count();
                            if($check_associated_call < 12){
                                // DEACTIVE THAT SPECIFIC COLUMN
                                $pc_students->update([
                                    'status' => PerformanceCoachStudents::DEACTIVE
                                ]);
                                // INSERT NEW COLUMN WITH ACTIVE STATUS
                                $pc_student = new PerformanceCoachStudents();
                                $pc_student->student_id = $val;
                                $pc_student->performance_coach_id = $pcId;
                                $pc_student->first_batch_starting_date = $pc_students->first_batch_starting_date;
                                $pc_student->longest_batch_end_date = $pc_students->longest_batch_end_date;
                                $pc_student->created_by = $this->user->id;
                                $pc_student->save();

                                // UPDATE EXISTING CALL WITH NEW PC
                                $update_call_schedule = PerformanceCoachCallSchedule::where('student_id', $val)->whereNull('call_initiated_on')->update([
                                    'performance_coach_id' => $pcId
                                ]);
                            } else{
                                $this->user->notifyNow(
                                    new PerformanceCoachAllocation($student->full_name . " already associated with 12 calls", $this->user)
                                );
                            }
                        } else{
                            // $update = PerformanceCoachStudents::where('performance_coach_id', $pc_students->performance_coach_id)->where('student_id', $val)->update([
                            //     'status' => PerformanceCoachStudents::DEACTIVE
                            // ]);
                            $pcs = new PerformanceCoachStudents();
                            $pcs->student_id = $val;
                            $pcs->performance_coach_id = $pcId;
                            $pcs->status = count($studentId) == 1 ? PerformanceCoachStudents::ACTIVE : PerformanceCoachStudents::PENDING;
                            $pcs->created_by = $this->user->id;
                            $pcs->first_batch_starting_date = date('Y-m-d H:i:s');
                            $pcs->longest_batch_end_date = date('Y-m-d H:i:s', strtotime('+90 days'));
                            // $pcs->first_batch_starting_date = $dateSt[0]->enrollment_code_created_at;
                            // $pcs->longest_batch_end_date = $dateEnd[0]->course_expiry_date;
                            $pcs->save();
                            
                            $this->callSchedular(
                                date('Y-m-d H:i:s'),
                                date('Y-m-d H:i:s', strtotime('+90 days')),
                                $val,
                                $pcId,
                                // $endDateCh
                            );

                            $editIs = PerformanceCoachStudents::where('student_id', $val)->where('status', PerformanceCoachStudents::PENDING)->update([
                                'status' => PerformanceCoachStudents::ACTIVE
                            ]);

                            $this->user->notifyNow(
                                new PerformanceCoachAllocation($student->full_name . " associated with new pc", $this->user)
                            );
                            
                        }

                    }
                } else{
                    $this->user->notifyNow(
                        new PerformanceCoachAllocation($student->full_name . " doesn't have any enrollment", $this->user)
                    );
                }

                
            }
        }
        return true;
    }

    public function callSchedular(
        $startDate,
        $endDate,
        $stuId,
        $pcId,
        // $endDateCh
    ) {
        $diff =
            strtotime($endDate) - strtotime($startDate) > 0
                ? (strtotime($endDate) - strtotime($startDate)) / 86400
                : null;

        if ($diff) {
            $this->countDate(
                1,
                $startDate,
                $endDate,
                $stuId,
                $pcId,
                // $endDateCh
            );
        }
    }

    public function countDate(
        $number,
        $stdate,
        $endDate,
        $stuId,
        $pcId,
        // $endDateCh
    ) {
        // $weeklyLimit = $this->config->item('weeklyLimit');
        $weeklyLimit = 12;
        if ($number <= $weeklyLimit) {
            if ($number == 1) {
                $stdate = date('Y-m-d', $this->findLastMonday($stdate));
            }
            $dueDate = date('Y-m-d', strtotime('+6 day', strtotime($stdate)));
            if ($dueDate < $endDate) {
                $pccs = new PerformanceCoachCallSchedule();
                $pccs->student_id = $stuId;
                $pccs->performance_coach_id = $pcId;
                $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                $pccs->due_on = $stdate;
                $pccs->overdue_on = $dueDate;
                $pccs->save();

                $stdate = $dueDate;
                // if ($endDateCh) {
                //     // t($stdate,1);
                //     $pccs = PerformanceCoachCallSchedule::where(
                //         'student_id',
                //         $stuId
                //     )
                //         ->where('due_on', $stdate)
                //         ->where('status', PerformanceCoachCallSchedule::ACTIVE)
                //         ->count();
                //     if ($pccs == 0) {
                //         $pccs = new PerformanceCoachCallSchedule();
                //         $pccs->student_id = $stuId;
                //         $pccs->performance_coach_id = $pcId;
                //         $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                //         $pccs->due_on = $stdate;
                //         $pccs->overdue_on = $dueDate;
                //         $pccs->save();
                //     }
                //     $stdate = $dueDate;
                // } else {
                //     $pccs = new PerformanceCoachCallSchedule();
                //     $pccs->student_id = $stuId;
                //     $pccs->performance_coach_id = $pcId;
                //     $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                //     $pccs->due_on = $stdate;
                //     $pccs->overdue_on = $dueDate;
                //     $pccs->save();

                //     $stdate = $dueDate;
                // }
                $this->countDate(
                    $number + 1,
                    date('Y-m-d', strtotime('+1 day', strtotime($stdate))),
                    $endDate,
                    $stuId,
                    $pcId,
                    // $endDateCh
                );
            } else {
                // $pccs = new PerformanceCoachCallSchedule();
                // $pccs->student_id = $stuId;
                // $pccs->performance_coach_id = $pcId;
                // $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
                // $pccs->due_on = $stdate;
                // $pccs->overdue_on = $dueDate;
                // $pccs->save();

                return true;
            }
        }
        // } elseif ($number > $weeklyLimit) {
        //     $dueDate = date('Y-m-d', strtotime('+29 day', strtotime($stdate)));
        //     if ($dueDate < $endDate) {
        //         if ($endDateCh) {
        //             // t($stdate,1);
        //             $pccs = PerformanceCoachCallSchedule::where(
        //                 'student_id',
        //                 $stuId
        //             )
        //                 ->where('due_on', $stdate)
        //                 ->where('status', PerformanceCoachCallSchedule::ACTIVE)
        //                 ->count();
        //             if ($pccs == 0) {
        //                 $pccs = new PerformanceCoachCallSchedule();
        //                 $pccs->student_id = $stuId;
        //                 $pccs->performance_coach_id = $pcId;
        //                 $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
        //                 $pccs->due_on = $stdate;
        //                 $pccs->overdue_on = $dueDate;
        //                 $pccs->save();
        //             }
        //             $stdate = $dueDate;
        //         } else {
        //             $pccs = new PerformanceCoachCallSchedule();
        //             $pccs->student_id = $stuId;
        //             $pccs->performance_coach_id = $pcId;
        //             $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
        //             $pccs->due_on = $stdate;
        //             $pccs->overdue_on = $dueDate;
        //             $pccs->save();

        //             $stdate = $dueDate;
        //         }
        //         $this->countDate(
        //             $number + 1,
        //             date('Y-m-d', strtotime('+1 day', strtotime($stdate))),
        //             $endDate,
        //             $stuId,
        //             $pcId,
        //             $endDateCh
        //         );
        //     } else {
        //         $pccs = new PerformanceCoachCallSchedule();
        //         $pccs->student_id = $stuId;
        //         $pccs->performance_coach_id = $pcId;
        //         $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
        //         $pccs->due_on = $stdate;
        //         $pccs->overdue_on = $dueDate;
        //         $pccs->save();

        //         return true;
        //     }
        // }
    }

    public function findLastMonday($stdate)
    {
        if (!is_numeric($stdate)) {
            $date = strtotime($stdate);
        }
        if (date('w', $date) == 1) {
            return $date;
        } else {
            return strtotime('last monday', $date);
        }
    }

    // public function callSchedular($startDate, $endDate, $stuId, $pcId, $endDateCh)
    // {
    //     $diff = strtotime($endDate) - strtotime($startDate) > 0 ? (strtotime($endDate) - strtotime($startDate)) / 86400 : null;

    //     if ($diff) {
    //         $this->countDate(1, $startDate, $endDate, $stuId, $pcId, $endDateCh);
    //     }
    // }

    // public function countDate($number, $stdate, $endDate, $stuId, $pcId, $endDateCh)
    // {
    //     // $weeklyLimit = $this->config->item('weeklyLimit');
    //     $weeklyLimit = 3;
    //     if ($number <= $weeklyLimit) {
    //         if ($number == 1) {
    //             $stdate = date('Y-m-d', $this->findLastMonday($stdate));
    //         }
    //         $dueDate = date('Y-m-d', strtotime("+6 day", strtotime($stdate)));
    //         if ($dueDate < $endDate) {
    //             if ($endDateCh) {
    //                 // t($stdate,1);
    //                 $pccs = PerformanceCoachCallSchedule::where('student_id', $stuId)->where('due_on', $stdate)->where('status', PerformanceCoachCallSchedule::ACTIVE)->count();
    //                 if($pccs == 0){
    //                     $pccs = new PerformanceCoachCallSchedule();
    //                     $pccs->student_id = $stuId;
    //                     $pccs->performance_coach_id = $pcId;
    //                     $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
    //                     $pccs->due_on = $stdate;
    //                     $pccs->overdue_on = $dueDate;
    //                     $pccs->save();
    //                 }
    //                 $stdate = $dueDate;
    //             } else {
    //                 $pccs = new PerformanceCoachCallSchedule();
    //                 $pccs->student_id = $stuId;
    //                 $pccs->performance_coach_id = $pcId;
    //                 $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
    //                 $pccs->due_on = $stdate;
    //                 $pccs->overdue_on = $dueDate;
    //                 $pccs->save();

    //                 $stdate = $dueDate;
    //             }
    //             $this->countDate($number + 1, date('Y-m-d', strtotime("+1 day", strtotime($stdate))), $endDate, $stuId, $pcId, $endDateCh);
    //         } else {
    //             $pccs = new PerformanceCoachCallSchedule();
    //             $pccs->student_id = $stuId;
    //             $pccs->performance_coach_id = $pcId;
    //             $pccs->type = PerformanceCoachCallSchedule::TYPE_WEEKLY;
    //             $pccs->due_on = $stdate;
    //             $pccs->overdue_on = $dueDate;
    //             $pccs->save();

    //             return true;
    //         }
    //     } elseif ($number > $weeklyLimit) {
    //         $dueDate = date('Y-m-d', strtotime("+29 day", strtotime($stdate)));
    //         if ($dueDate < $endDate) {
    //             if ($endDateCh) {
    //                 // t($stdate,1);
    //                 $pccs = PerformanceCoachCallSchedule::where('student_id', $stuId)->where('due_on', $stdate)->where('status', PerformanceCoachCallSchedule::ACTIVE)->count();
    //                 if ($pccs == 0) {
    //                     $pccs = new PerformanceCoachCallSchedule();
    //                     $pccs->student_id = $stuId;
    //                     $pccs->performance_coach_id = $pcId;
    //                     $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
    //                     $pccs->due_on = $stdate;
    //                     $pccs->overdue_on = $dueDate;
    //                     $pccs->save();
    //                 }
    //                 $stdate = $dueDate;
    //             } else {
    //                 $pccs = new PerformanceCoachCallSchedule();
    //                 $pccs->student_id = $stuId;
    //                 $pccs->performance_coach_id = $pcId;
    //                 $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
    //                 $pccs->due_on = $stdate;
    //                 $pccs->overdue_on = $dueDate;
    //                 $pccs->save();

    //                 $stdate = $dueDate;
    //             }
    //             $this->countDate($number + 1, date('Y-m-d', strtotime("+1 day", strtotime($stdate))), $endDate, $stuId, $pcId, $endDateCh);
    //         } else {
    //             $pccs = new PerformanceCoachCallSchedule();
    //             $pccs->student_id = $stuId;
    //             $pccs->performance_coach_id = $pcId;
    //             $pccs->type = PerformanceCoachCallSchedule::TYPE_MONTHLY;
    //             $pccs->due_on = $stdate;
    //             $pccs->overdue_on = $dueDate;
    //             $pccs->save();

    //             return true;
    //         }
    //     }
    // }

    // public function findLastMonday($stdate)
    // {
    //     if (!is_numeric($stdate))
    //         $date = strtotime($stdate);
    //     if (date('w', $date) == 1)
    //         return $date;
    //     else
    //         return strtotime(
    //             'last monday',
    //             $date
    //         );
    // }
}
