<?php

namespace Modules\CourseCompletionMaster\Http\Traits;

use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;

trait CourseCompletionMasterHelpers
{
    public function mcqValid($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (isset($criteria[0]['lms_mcq']) && $criteria[0]['lms_mcq'] == 'Y') {
            return 'Y';
        }
    }

    public function totalWittenExercisesCompleted(
        $student_id,
        $enrollment_id,
        $bootcamp_id
    ) {
        if ($bootcamp_id !== null) {
            return app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent(
                $student_id,
                $enrollment_id,
                $bootcamp_id
            );
        }

        return app(
            CourseCompletionMasterController::class
        )->getWrittenDoneByStudent($student_id, $enrollment_id);
    }
}
