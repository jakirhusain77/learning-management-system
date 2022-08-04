<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\AssignmentTag\Http\Resources\TagResource;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;

class StudentIndexResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'full_name',
                    'status',
                    'email',
                    'phone',
                    'id',
                    'reg_code'
                ])
            ),
            'last_login' => $this->getLastLogin($this->last_login),
            // 'enrollment_form_filled' => $this->enrollment_form_filled($this->id),
            'enrollment_form_filled' => $this->enrollment_form_filled($this->enrollment_form_filled_at),
            'courses' => $this->courses($this->enrollments),
            'bootcamp' => $this->bootcamp($this->enrollments),
            'packages' => EnrollmentsForStudentResource::collection(
                $this->customizeEnrollments($this->enrollments)
            ),
            'batches' => $this->batch($this->enrollments),
            'tags' => TagResource::collection($this->tags)
        ];
    }

    private function getLastLogin($last_login){
        if(!is_null($last_login)){
            return date('Y-m-d H:i:s', strtotime($last_login));
        } else{
            return NULL;
        }
    }

    protected function enrollment_form_filled($enrollment_form_filled){
        // $if_filled = EnrollmentQuestionAnswer::where('student_id', $student_id)->get();
        // if(count($if_filled) > 0){
        if(!is_null($enrollment_form_filled)){
            $res = 'Y';
        } else{
            $res = 'N';
        }
        return $res;
    }

    protected function courses($list)
    {
        $enrollments = collect($list);
        $tree = collect([]);
        // First filter the enrollments where bootcamp is not null
        $enrollments
        ->where('bootcamp_name',null)
        ->where('package_id',null)
        ->map(function ($enrollment) use ($tree) {
            $tree->push([
                'course_name' => $enrollment->course->course_name,
                'course_batch' => $enrollment?->batch?->batch_date
            ]);
        });

        return $tree->unique()->all();
    }

    protected function batch($list)
    {
        $enrollments = collect($list);
        $tree = collect([]);
        // First filter the enrollments where bootcamp is not null
        $enrollments->map(function ($enrollment) use ($tree) {
            $tree->push([
                'id' => $enrollment?->batch?->id,
                'batch_date' => $enrollment?->batch?->batch_date
            ]);
        });

        return $tree->unique()->all();
    }

    /**
     * @param $list
     * @return array
     */
    protected function bootcamp($list): array
    {
        $enrollments = collect($list);
        $tree = collect([]);
        // First filter the enrollments where bootcamp is not null
        $enrollments
            ->whereNotNull('bootcamp_name')
            ->map(function ($enrollment) use ($tree) {
                if (!$tree->flatten()->contains($enrollment->bootcamp_name)) {
                    $tree->push([
                        'name' => $enrollment->bootcamp_name,
                        'courses' => [
                            [
                                'course_name' =>
                                    $enrollment->course->course_name,
                                'course_batch' => $enrollment?->batch
                                    ?->batch_date
                            ]
                        ]
                    ]);
                } else {
                    $tree->map(function ($item, $key) use ($tree, $enrollment) {
                        if ($item['name'] = $enrollment->bootcamp_name) {
                            $newParentArray = collect($tree[$key]);
                            $newArray = collect($tree[$key]['courses']);
                            $newArray->push([
                                'course_name' =>
                                    $enrollment->course->course_name,
                                'course_batch' => $enrollment?->batch?->batch_date
                            ]);
                            $newParentArray['courses'] = $newArray
                                ->unique()
                                ->all();
                            $tree[$key] = $newParentArray->unique()->all();
                        }
                    });
                }
            });

        return $tree->unique()->all();
    }

    /**
     * @param $enrollments
     * @return array
     */
    protected function customizeEnrollments($enrollments): array
    {
        $collection = collect($enrollments);
        return $collection->whereNotNull('package_id')->unique('package_id')->all();
    }
}
