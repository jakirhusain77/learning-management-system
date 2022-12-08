<?php

namespace Modules\PerformanceCoach\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachMasterResource;
use Modules\PerformanceCoach\Http\Resources\PerformanceCoachResource;
use Modules\PerformanceCoach\Http\Traits\PCMasterTrait;
use Modules\PerformanceCoach\Repositories\Interfaces\CoachRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;

class PerformanceCoachController extends Controller
{
    use PCMasterTrait;

    public function __construct(
        protected PerformanceCoachCallRepositoryInterface $performanceCoachCallRepository,
        protected StudentForPerformanceCoachRepositoryInterface $performanceCoachRepository,
        protected CoachRepositoryInterface $coachRepository
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function coach_list(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachResource::collection(
            $this->coachRepository->allWithSearch(['*'], [], $rows)
        );
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function coach_list_details(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PerformanceCoachMasterResource::collection(
            $this->coachRepository->allWithSearch(['*'], [], $rows)
        )->additional([
            'meta' => [
                'totalData' => $this->coachRepository->allWithSearchWithOutPaginationCount(),
                // 'total_evaluator' => $this->EvaluatorRepository->total_evaluator(),
                // 'total_active_evaluator' => $this->EvaluatorRepository->total_active_evaluator(),
                // 'total_deactive_evaluator' => $this->EvaluatorRepository->total_deactive_evaluator(),
                'range' => $this->calculateRangeForCursors($rows)
            ]
        ]);
    }

    // public function pc_allocate(PCAllocationRequest $request)
    // {
    //     // FOR TESTING, WRITING QUERY HERE. WILL UPDATE IT TO REPOSITORY WHEN DONE
    //     $studentId = $request->input('studentId');
    //     $pcId = $request->input('pcId');
    //     $count = 0;

    //     if ($studentId && $pcId) {
    //         foreach ($studentId as $key => $val) {
    //             $pcChange = false;
    //             $stDateCh = false;
    //             $endDateCh = false;
    //             $update = false;

    //             $dateSt = Enrollment::where('student_id', $val)
    //                 ->where('status', 1)
    //                 ->where('enrollment_code_created_at', '!=', null)
    //                 ->where(
    //                     'enrollment_code_created_at',
    //                     '!=',
    //                     '0000-00-00 00:00:00'
    //                 )
    //                 ->orderBy('enrollment_code_created_at', 'ASC')
    //                 ->limit(1)
    //                 ->get();
    //             $dateEnd = Enrollment::where('student_id', $val)
    //                 ->where('status', 1)
    //                 ->where('enrollment_code_created_at', '!=', null)
    //                 ->where(
    //                     'enrollment_code_created_at',
    //                     '!=',
    //                     '0000-00-00 00:00:00'
    //                 )
    //                 ->orderBy('enrollment_code_created_at', 'DESC')
    //                 ->limit(1)
    //                 ->get();

    //             if ($dateSt && $dateEnd) {
    //                 $count_student_pc_mapping = PerformanceCoachStudents::where(
    //                     'student_id',
    //                     $val
    //                 )->get();
    //                 if (count($count_student_pc_mapping) > 0) {
    //                     $oldPcFetch =
    //                         $count_student_pc_mapping[0]->performance_coach_id;
    //                     if ($oldPcFetch != $pcId) {
    //                         $pcChange = true;
    //                     }

    //                     $update = true;
    //                     $fetchDetails = PerformanceCoachStudents::where(
    //                         'student_id',
    //                         $val
    //                     )->get();
    //                     $stDateCh =
    //                         $fetchDetails[0]['first_batch_starting_date'] !=
    //                         date(
    //                             'Y-m-d',
    //                             strtotime(
    //                                 $dateSt[0]['enrollment_code_created_at']
    //                             )
    //                         )
    //                             ? true
    //                             : false;
    //                     $endDateCh =
    //                         $fetchDetails[0]['longest_batch_end_date'] !=
    //                         date(
    //                             'Y-m-d',
    //                             strtotime($dateEnd[0]['course_expiry_date'])
    //                         )
    //                             ? true
    //                             : false;

    //                     // update portion
    //                     $editIs = PerformanceCoachStudents::where(
    //                         'student_id',
    //                         $val
    //                     )->update([
    //                         // 'status' => 2,
    //                         'updated_by' => auth()->user()->id,
    //                         'updated_at' => date('Y-m-d H:i:s', time())
    //                     ]);

    //                     if ($editIs) {
    //                         $count++;
    //                     }
    //                 }
    //                 if (
    //                     $dateSt[0]['enrollment_code_created_at'] &&
    //                     $dateEnd[0]['course_expiry_date']
    //                 ) {
    //                     $pcs = new PerformanceCoachStudents();
    //                     $pcs->student_id = $val;
    //                     $pcs->performance_coach_id = $pcId;
    //                     // $pcs->status = 1;
    //                     $pcs->created_by = 1;
    //                     $pcs->first_batch_starting_date =
    //                         $dateSt[0]->enrollment_code_created_at;
    //                     $pcs->longest_batch_end_date =
    //                         $dateEnd[0]->course_expiry_date;
    //                     $pcs->save();
    //                     $count++;
    //                 }
    //                 if (count($studentId) == 1) {
    //                     if ($pcChange) {
    //                         PerformanceCoachCallSchedule::where(
    //                             'performance_coach_id',
    //                             $oldPcFetch
    //                         )
    //                             ->where('student_id', $val)
    //                             ->update([
    //                                 'status' => 2
    //                             ]);
    //                         $this->callSchedular(
    //                             $dateSt[0]['enrollment_code_created_at'],
    //                             $dateEnd[0]['course_expiry_date'],
    //                             $val,
    //                             $pcId,
    //                             $endDateCh
    //                         );
    //                     } elseif ($stDateCh) {
    //                         PerformanceCoachCallSchedule::where(
    //                             'student_id',
    //                             $val
    //                         )->update([
    //                             'status' => 3
    //                         ]);
    //                         $this->callSchedular(
    //                             $dateSt[0]['enrollment_code_created_at'],
    //                             $dateEnd[0]['course_expiry_date'],
    //                             $val,
    //                             $pcId,
    //                             $endDateCh
    //                         );
    //                     } elseif ($endDateCh) {
    //                         $endDate = date(
    //                             'Y-m-d',
    //                             strtotime($dateEnd[0]['course_expiry_date'])
    //                         );
    //                         PerformanceCoachCallSchedule::where(
    //                             'student_id',
    //                             $val
    //                         )
    //                             ->where('overdue_on', '>', $endDate)
    //                             ->update([
    //                                 'status' => 3
    //                             ]);
    //                         $this->callSchedular(
    //                             $dateSt[0]['enrollment_code_created_at'],
    //                             $dateEnd[0]['course_expiry_date'],
    //                             $val,
    //                             $pcId,
    //                             $endDateCh
    //                         );
    //                     } elseif (!$update) {
    //                         $this->callSchedular(
    //                             $dateSt[0]['enrollment_code_created_at'],
    //                             $dateEnd[0]['course_expiry_date'],
    //                             $val,
    //                             $pcId,
    //                             $endDateCh
    //                         );
    //                     }
    //                 }
    //             }
    //         }
    //     }
    // }

    // public function callSchedular(
    //     $startDate,
    //     $endDate,
    //     $stuId,
    //     $pcId,
    //     $endDateCh
    // ) {
    //     $diff =
    //         strtotime($endDate) - strtotime($startDate) > 0
    //             ? (strtotime($endDate) - strtotime($startDate)) / 86400
    //             : null;

    //     if ($diff) {
    //         $this->countDate(
    //             1,
    //             $startDate,
    //             $endDate,
    //             $stuId,
    //             $pcId,
    //             $endDateCh
    //         );
    //     }
    // }

    // public function countDate(
    //     $number,
    //     $stdate,
    //     $endDate,
    //     $stuId,
    //     $pcId,
    //     $endDateCh
    // ) {
    //     // $weeklyLimit = $this->config->item('weeklyLimit');
    //     $weeklyLimit = 12;
    //     if ($number <= $weeklyLimit) {
    //         if ($number == 1) {
    //             $stdate = date('Y-m-d', $this->findLastMonday($stdate));
    //         }
    //         $dueDate = date('Y-m-d', strtotime('+6 day', strtotime($stdate)));
    //         if ($dueDate < $endDate) {
    //             if ($endDateCh) {
    //                 // t($stdate,1);
    //                 $pccs = PerformanceCoachCallSchedule::where(
    //                     'student_id',
    //                     $stuId
    //                 )
    //                     ->where('due_on', $stdate)
    //                     ->where('status', 1)
    //                     ->count();
    //                 if ($pccs == 0) {
    //                     $pccs = new PerformanceCoachCallSchedule();
    //                     $pccs->student_id = $stuId;
    //                     $pccs->performance_coach_id = $pcId;
    //                     $pccs->type = 1;
    //                     $pccs->due_on = $stdate;
    //                     $pccs->overdue_on = $dueDate;
    //                     $pccs->save();
    //                 }
    //                 $stdate = $dueDate;
    //             } else {
    //                 $pccs = new PerformanceCoachCallSchedule();
    //                 $pccs->student_id = $stuId;
    //                 $pccs->performance_coach_id = $pcId;
    //                 $pccs->type = 1;
    //                 $pccs->due_on = $stdate;
    //                 $pccs->overdue_on = $dueDate;
    //                 $pccs->save();

    //                 $stdate = $dueDate;
    //             }
    //             $this->countDate(
    //                 $number + 1,
    //                 date('Y-m-d', strtotime('+1 day', strtotime($stdate))),
    //                 $endDate,
    //                 $stuId,
    //                 $pcId,
    //                 $endDateCh
    //             );
    //         } else {
    //             $pccs = new PerformanceCoachCallSchedule();
    //             $pccs->student_id = $stuId;
    //             $pccs->performance_coach_id = $pcId;
    //             $pccs->type = 1;
    //             $pccs->due_on = $stdate;
    //             $pccs->overdue_on = $dueDate;
    //             $pccs->save();

    //             return true;
    //         }
    //     } elseif ($number > $weeklyLimit) {
    //         $dueDate = date('Y-m-d', strtotime('+29 day', strtotime($stdate)));
    //         if ($dueDate < $endDate) {
    //             if ($endDateCh) {
    //                 // t($stdate,1);
    //                 $pccs = PerformanceCoachCallSchedule::where(
    //                     'student_id',
    //                     $stuId
    //                 )
    //                     ->where('due_on', $stdate)
    //                     ->where('status', 1)
    //                     ->count();
    //                 if ($pccs == 0) {
    //                     $pccs = new PerformanceCoachCallSchedule();
    //                     $pccs->student_id = $stuId;
    //                     $pccs->performance_coach_id = $pcId;
    //                     $pccs->type = 2;
    //                     $pccs->due_on = $stdate;
    //                     $pccs->overdue_on = $dueDate;
    //                     $pccs->save();
    //                 }
    //                 $stdate = $dueDate;
    //             } else {
    //                 $pccs = new PerformanceCoachCallSchedule();
    //                 $pccs->student_id = $stuId;
    //                 $pccs->performance_coach_id = $pcId;
    //                 $pccs->type = 1;
    //                 $pccs->due_on = $stdate;
    //                 $pccs->overdue_on = $dueDate;
    //                 $pccs->save();

    //                 $stdate = $dueDate;
    //             }
    //             $this->countDate(
    //                 $number + 1,
    //                 date('Y-m-d', strtotime('+1 day', strtotime($stdate))),
    //                 $endDate,
    //                 $stuId,
    //                 $pcId,
    //                 $endDateCh
    //             );
    //         } else {
    //             $pccs = new PerformanceCoachCallSchedule();
    //             $pccs->student_id = $stuId;
    //             $pccs->performance_coach_id = $pcId;
    //             $pccs->type = 1;
    //             $pccs->due_on = $stdate;
    //             $pccs->overdue_on = $dueDate;
    //             $pccs->save();

    //             return true;
    //         }
    //     }
    // }

    // public function findLastMonday($stdate)
    // {
    //     if (!is_numeric($stdate)) {
    //         $date = strtotime($stdate);
    //     }
    //     if (date('w', $date) == 1) {
    //         return $date;
    //     } else {
    //         return strtotime('last monday', $date);
    //     }
    // }
}
