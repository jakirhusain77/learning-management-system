<?php

namespace Modules\PerformanceCoach\Http\Traits;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Student\Entities\Student;
use Throwable;

trait PerformanceCoachingPauseAndResume
{
    /**
     * @throws Throwable
     */
    public function performanceCoachingUpdateStatus(
        Request $request,
        Student $student
    ): JsonResponse {
        $request->validate([
            'pcId' => 'nullable|integer|exists:users,id'
        ]);

        if (!$request->has('pcId')) {
            // get the student latest performanceCoachStartAndPause request from relationship
            $performanceCoachStartAndPause = $student
                ->performanceCoachStartAndPause()
                ->where(
                    'status',
                    '=',
                    PerformanceCoachStartAndPause::REQUEST_FOR_PAUSE
                )
                ->latest()
                ->first();

            // if the student has no performanceCoachStartAndPause request
            if (is_null($performanceCoachStartAndPause)) {
                return apiResponse(
                    '',
                    'Student did not requested for pausing performance coaching.'
                );
            }

            DB::transaction(function () use (
                $performanceCoachStartAndPause,
                $student
            ) {
                // update the performanceCoachStartAndPause to paused
                $performanceCoachStartAndPause->update([
                    'status' =>
                        PerformanceCoachStartAndPause::REQUEST_PAUSE_APPROVED_BY_ADMIN,
                    'pause_approved_on' => now(),
                    'pause_approved_by' => auth()->id()
                ]);

                // update the performance coach schedule missed calls is_update_able to not updatable
                PerformanceCoachCallSchedule::query()
                    ->where('student_id', $student->id)
                    ->missedCall()
                    ->update([
                        'is_update_able' =>
                            PerformanceCoachCallSchedule::IS_NOT_UPDATE_ABLE
                    ]);

                // delete the performance coach schedule upcoming calls
                PerformanceCoachCallSchedule::query()
                    ->where('student_id', $student->id)
                    ->upcomingCall()
                    ->delete();

                // add the activity log that the student performance coaching is paused
                activity('performance-coaching-status')
                    ->causedBy(auth()->user())
                    ->event('paused')
                    ->performedOn($student)
                    ->withProperties([
                        'pause_approved_on' => now(),
                        'pause_approved_by' => auth()->id()
                    ])
                    ->log(
                        $student->full_name .
                            ' (' .
                            $student->email .
                            ') ' .
                            'performance coaching paused by ' .
                            auth()->user()->full_name .
                            ' (' .
                            auth()->user()->email .
                            ')'
                    );
            });

            // return the response
            return apiResponse('', 'Student paused successfully');
        }

        // if the performance coach is not active
        $performanceCoach = User::query()
            ->where('id', $request->pcId)
            ->where('status', User::USER_APPROVED)
            ->first();
        if (is_null($performanceCoach)) {
            return apiResponse(
                '',
                'selected performance coach is not active.',
                'error',
                400
            );
        }

        // get the student latest performanceCoachStartAndPause request from relationship
        $performanceCoachStartAndPause = $student
            ->performanceCoachStartAndPause()
            ->where(
                'status',
                '=',
                PerformanceCoachStartAndPause::REQUEST_FOR_RESUME
            )
            ->latest()
            ->first();

        // if the student has no performanceCoachStartAndPause request
        if (is_null($performanceCoachStartAndPause)) {
            return apiResponse(
                '',
                'Student did not requested for resuming performance coaching.'
            );
        }

        // get the performance coach call schedule for the student where type is weekly
        $performanceCoachScheduleCalls = PerformanceCoachCallSchedule::query()
            ->where('student_id', $student->id)
            ->where('type', PerformanceCoachCallSchedule::TYPE_WEEKLY)
            ->whereHas('callOutcome')
            ->count();

        // if the $request->pcId is equal to the performance coach id of the student latest performanceCoach
        $performanceCoachStudent = $student
            ->performanceCoaches()
            ->where('performance_coach_id', $request->pcId)
            ->where('status', PerformanceCoachStudents::ACTIVE)
            ->first();
        if (!is_null($performanceCoachStudent)) {
            // get the performance coach call schedule for the student where type is weekly
            $performanceCoachScheduleCalls += PerformanceCoachCallSchedule::query()
                ->where('student_id', $student->id)
                ->where('type', PerformanceCoachCallSchedule::TYPE_WEEKLY)
                ->missedCall()
                ->count();
        }

        $totalCalls = 12 - $performanceCoachScheduleCalls;
        $firstCallDueOn = Carbon::now()
            ->startOfWeek()
            ->format('Y-m-d');
        $firstCallOverdueOn = Carbon::make($firstCallDueOn)
            ->addDays(6)
            ->format('Y-m-d');

        $calls = [];
        for ($i = 0; $i < $totalCalls; $i++) {
            $calls[] = [
                'student_id' => $student->id,
                'performance_coach_id' => (int) $request->pcId,
                'type' => PerformanceCoachCallSchedule::TYPE_WEEKLY,
                'call_initiated_on' => null,
                'due_on' => $firstCallDueOn,
                'overdue_on' => $firstCallOverdueOn,
                'status' => PerformanceCoachCallSchedule::ACTIVE,
                'created_at' => now(),
                'updated_at' => now()
            ];
            $firstCallDueOn = Carbon::make($firstCallOverdueOn)
                ->addDay()
                ->format('Y-m-d');
            $firstCallOverdueOn = Carbon::make($firstCallDueOn)
                ->addDays(6)
                ->format('Y-m-d');
        }

        DB::transaction(function () use (
            $request,
            $performanceCoachStartAndPause,
            $calls,
            $student
        ) {
            // update the student latest resume performanceCoachStartAndPause request to approved
            $performanceCoachStartAndPause->update([
                'status' =>
                    PerformanceCoachStartAndPause::REQUEST_RESUME_APPROVED_BY_ADMIN,
                'resume_approved_on' => now(),
                'resume_approved_by' => auth()->id()
            ]);

            // check if the performance coach students doesn't have a record for this student and performance coach then create one
            $performanceCoachStudent = $student
                ->performanceCoaches()
                ->where('performance_coach_id', $request->pcId)
                ->first();
            if (is_null($performanceCoachStudent)) {
                $student->performanceCoaches()->update([
                    'status' => PerformanceCoachStudents::DEACTIVE,
                    'last_recently_added_visit' => null
                ]);

                $student->performanceCoachCalls()->update([
                    'is_old_pc' => 'Y'
                ]);

                $student->performanceCoaches()->create([
                    'performance_coach_id' => $request->pcId,
                    'created_by' => auth()->id()
                ]);
            } else {
                $student->performanceCoaches()->update([
                    'status' => PerformanceCoachStudents::DEACTIVE
                ]);

                $performanceCoachStudent->fresh()->update([
                    'status' => PerformanceCoachStudents::ACTIVE
                ]);
            }

            // insert the calls
            PerformanceCoachCallSchedule::query()->insert($calls);

            // add the activity log that the student performance coaching is paused
            activity('performance-coaching-status')
                ->causedBy(auth()->user())
                ->event('resumed')
                ->performedOn($student)
                ->withProperties([
                    'resume_approved_on' => now(),
                    'resume_approved_by' => auth()->id()
                ])
                ->log(
                    $student->full_name .
                        ' (' .
                        $student->email .
                        ') ' .
                        'performance coaching resumed by ' .
                        auth()->user()->full_name .
                        ' (' .
                        auth()->user()->email .
                        ')'
                );
        });

        // return the response
        return apiResponse('', 'Student resumed successfully.');
    }
}
