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
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Entities\NPSFormReasonMaping;
use Modules\StudentFrontendEnrollment\Http\Resources\ClassCSATResource;

trait NPSTrait
{
    private NPSFormReason $npsFormReasonModel;

    public function __construct(
        NPSFormReason $npsFormReasonModel
    )
    {
        $this->npsFormReasonModel = $npsFormReasonModel;
    }

    public function getNPSReason()
    {
        return $this->npsFormReasonModel::query()
                    ->get();
    }

    public function submit_nps(Request $request)
    {
        DB::transaction(function () use ($request){
            // table => 'nps_form'
            $nps_form = new NPSForm();
            $nps_form->student_id = auth('student')->user()->id;
            $nps_form->enrollment_id = $request->enrollment_id;
            $nps_form->course_id = $request->course_id;
            $nps_form->batch_id = $request->batch_id;
            $nps_form->survey_type = $request->survey_type;
            $nps_form->rating = $request->rating;
            $nps_form->reason = $request->reason ? $request->reason : null;
            $nps_form->experience = $request->experience ? $request->experience : null;
            $nps_form->suggestions = $request->suggestions ? $request->suggestions : null;
            $nps_form->save();

            $nps_id = $nps_form->id;

            $reason_id = $request->reason_id;

            for($i=0;$i<count($reason_id);$i++){
                // table => 'nps_form_reason_maping'
                $nps_form_reason_maping = new NPSFormReasonMaping();
                $nps_form_reason_maping->nps_id = $nps_id;
                $nps_form_reason_maping->reason_id = $reason_id[$i];
                $nps_form_reason_maping->save();
            }
        });

        return apiResponse([], 'Submitted');
    }

}
