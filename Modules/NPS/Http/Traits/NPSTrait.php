<?php

namespace Modules\NPS\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Http\Resources\NPSFormReasonResource;
use Modules\NPS\Http\Resources\NPSFormResource;
use Modules\NPS\Http\Resources\NPSSurveyResource;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

trait NPSTrait
{
    private NPSFormRepositoryInterface $NPSFormRepository;
    private NPSFormReasonRepositoryInterface $NPSFormReasonRepository;
    private NPSFormReasonMapinRepositoryInterface $NPSFormReasonMapinRepository;
    private EnrollmentRepositoryInterface $EnrollmentRepository;

    public function __construct(
        NPSFormRepositoryInterface $NPSFormRepository,
        NPSFormReasonRepositoryInterface $NPSFormReasonRepository,
        NPSFormReasonMapinRepositoryInterface $NPSFormReasonMapinRepository,
        EnrollmentRepositoryInterface $EnrollmentRepository
    ) {
        $this->NPSFormReasonRepository = $NPSFormReasonRepository;
        $this->EnrollmentRepository = $EnrollmentRepository;
        $this->NPSFormReasonMapinRepository= $NPSFormReasonMapinRepository;
        $this->NPSFormRepository = $NPSFormRepository;
    }

    /**
     * Display a listing of the resource.
     * @return mixed
     */
    public function getNPSFormReason(): mixed
    {
        return $this->NPSFormReasonRepository->allWithOutPagination();
    }

    /**
     * @param $id
     * Display a listing of the resource.
     * @return mixed
     */
    public function getSurveyData($id): mixed
    {
        $surveyData = NPSSurveyResource::make(
            $this->EnrollmentRepository->findById($id)
        );

        if (isset($surveyData->passing_criteria)) {
            $criteria = json_decode($surveyData->passing_criteria, true);
            if (
                isset($criteria[0]['lms_mcq']) &&
                $criteria[0]['lms_mcq'] == 'Y'
            ) {
                $mcqVaild = 'Y';
            } else {
                $mcqVaild = 'N';
            }
        } else {
            $mcqVaild = 'Y';
        }

        $npsCountOneMonth = $this->NPSFormRepository->getNPSData(
            $id,
            NPSForm::SURVEY_TYPE_1
        );
        $npsCountComplete = $this->NPSFormRepository->getNPSData(
            $id,
            NPSForm::SURVEY_TYPE_2
        );

        $allreasons = $this->getNPSFormReason();
        $res = [
            'status' => 1,
            'survey_status' => NPSForm::SURVEY_TYPE_1,
            'name' => $surveyData->student->full_name,
            'Email' => $surveyData->student->email,
            'courseName' => $surveyData->course->course_name
                ? $surveyData->course->course_name
                : '',
            'batchName' => $surveyData->batch->batch_date
                ? $surveyData->batch->batch_date
                : '',
            'course_id' => $surveyData->course->course_id
                ? $surveyData->course->id
                : '',
            'batch_id' => $surveyData->batch->id ? $surveyData->batch->id : '',
            'enrollId' => $surveyData->id ? $surveyData->id : '',
            'resones' => $allreasons,
            'message' => ''
        ];

        if (
            $surveyData->enrollment_code_created_at &&
            strtotime($surveyData->enrollment_code_created_at) <
                strtotime('-30 days') &&
            $npsCountOneMonth == 0
        ) {
            $res = [
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_1,
                'name' => $surveyData->student->full_name,
                'Email' => $surveyData->student->email,
                'courseName' => $surveyData->course->course_name
                    ? $surveyData->course->course_name
                    : '',
                'batchName' => $surveyData->batch->batch_date
                    ? $surveyData->batch->batch_date
                    : '',
                'course_id' => $surveyData->course->id
                    ? $surveyData->course->id
                    : '',
                'batch_id' => $surveyData->batch->id
                    ? $surveyData->batch->id
                    : '',
                'enrollId' => $surveyData->id ? $surveyData->id : '',
                'resones' => $allreasons,
                'message' => ''
            ];
        } elseif (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 1 &&
            $mcqVaild == 'Y' &&
            $npsCountComplete == 0
        ) {
            $res = [
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_2,
                'name' => $surveyData->student->full_name,
                'Email' => $surveyData->student->email,
                'courseName' => $surveyData->course->course_name
                    ? $surveyData->course->course_name
                    : '',
                'batchName' => $surveyData->batch->batch_date
                    ? $surveyData->batch->batch_date
                    : '',
                'course_id' => $surveyData->course->id
                    ? $surveyData->course->id
                    : '',
                'batch_id' => $surveyData->batch->id
                    ? $surveyData->batch->id
                    : '',
                'enrollId' => $surveyData->id ? $surveyData->id : '',
                'resones' => $allreasons,
                'message' => ''
            ];
        } elseif (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 0 &&
            $mcqVaild == 'N' &&
            $npsCountComplete == 0
        ) {
            $res = [
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_2,
                'name' => $surveyData->student->full_name,
                'Email' => $surveyData->student->email,
                'courseName' => $surveyData->course->course_name
                    ? $surveyData->course->course_name
                    : '',
                'batchName' => $surveyData->batch->batch_date
                    ? $surveyData->batch->batch_date
                    : '',
                'course_id' => $surveyData->course->id
                    ? $surveyData->course->id
                    : '',
                'batch_id' => $surveyData->batch->id
                    ? $surveyData->batch->id
                    : '',
                'enrollId' => $surveyData->id ? $surveyData->id : '',
                'resones' => $allreasons,
                'message' => ''
            ];
        } else {
            $res = [
                'status' => 1,
                'message' => 'survey Not needed '
            ];
        }

        return $this->apiResponse($res);
    }
}
