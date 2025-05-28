<?php

namespace Modules\Student\Http\Traits;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

trait CheckListingFiltersValidation
{
    private $dateFormatYmd = 'date_format:Y-m-d';
    /**
     * @param $courseIds
     * @return bool
     */
    public function checkCourseIds($courseIds): bool
    {
        Validator::make(
            ['course_id' => $courseIds],
            [
                'course_id' => ['array'],
                'course_id.*' => [
                    'required_with:course_id',
                    'exists:courses,id'
                ]
            ]
        )->validate();

        return true;
    }


    /**
     * @param $packageIds
     * @return bool
     */
    public function checkPackageIds($packageIds): bool
    {
        Validator::make(
            ['package_id' => $packageIds],
            [
                'package_id' => 'array',
                'package_id.*' => [
                    'required_with:package_id',
                    'exists:packages,id'
                ]
            ]
        )->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    public function checkEnrollmentDate($data): bool
    {
        Validator::make($data, [
            'enrollment_created_date_from' => [
                'required',
                'date',
                $this->dateFormatYmd
            ],
            'enrollment_created_date_to' => [
                'required',
                'date',
                $this->dateFormatYmd
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    public function checkStudentDate($data): bool
    {
        Validator::make($data, [
            'student_created_date_from' => [
                'required',
                'date',
                $this->dateFormatYmd
            ],
            'student_created_date_to' => [
                'required',
                'date',
                $this->dateFormatYmd
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    public function checkEnrollmentFormFilledDate($data): bool
    {
        Validator::make($data, [
            'enrollment_form_filled_date_from' => [
                'required',
                'date',
                $this->dateFormatYmd
            ],
            'enrollment_form_filled_date_to' => [
                'required',
                'date',
                $this->dateFormatYmd
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $question
     * @param Collection $data
     * @param $bool
     * @return int|mixed
     */
    public function checkQuestion($question, Collection $data, $bool): mixed
    {
        $filtered = $data->filter(function ($item) use ($question) {
            return $item['question_id'] == $question;
        });
        if ($bool === true) {
            return $filtered->first();
        }
        return count($filtered->all());
    }
}
