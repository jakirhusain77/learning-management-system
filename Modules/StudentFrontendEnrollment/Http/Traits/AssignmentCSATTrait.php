<?php

namespace Modules\StudentFrontendEnrollment\Http\Traits;

use Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Throwable;
use DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasonsMapping;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;
use Modules\StudentFrontendEnrollment\Http\Resources\ClassCSATResource;

trait AssignmentCSATTrait
{

    public function submit_assignment_csat(Request $request)
    {
        DB::transaction(function () use ($request){
            // table => 'assignment_csat_form'
            $assignment_csat_form = new AssignmentCSATForm();
            $assignment_csat_form->student_id = $request->student_id;
            $assignment_csat_form->enrollment_id = $request->enrollment_id;
            $assignment_csat_form->assignment_id = $request->assignment_id;
            $assignment_csat_form->course_id = $request->course_id;
            $assignment_csat_form->batch_id = $request->batch_id;
            $assignment_csat_form->package_id = $request->package_id;
            $assignment_csat_form->rating = $request->rating;
            $assignment_csat_form->comment = $request->comment;
            $assignment_csat_form->other = $request->other ? $request->other : null;
            $assignment_csat_form->save();

            $assignment_csat_form_id = $assignment_csat_form->id;

            $reason_id = $request->reason_id;
            // $reason_id = explode(",", $request->reason_id);

            for($i=0;$i<count($reason_id);$i++){
                // table => 'assignment_csat_form_reason_maping'
                $assignmentcsatformreasonmapping = new AssignmentCSATFormReasonsMapping();
                $assignmentcsatformreasonmapping->csat_id = $assignment_csat_form_id;
                $assignmentcsatformreasonmapping->reason_id = $reason_id[$i];
                $assignmentcsatformreasonmapping->save();
            }
        });

        return apiResponse([], 'Submitted');
    }

}
