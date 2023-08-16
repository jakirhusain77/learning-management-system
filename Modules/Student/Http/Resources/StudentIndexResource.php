<?php

namespace Modules\Student\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\AssignmentTag\Http\Resources\TagResource;

class StudentIndexResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        $phone_code = $this?->countryRelation?->phone_code;
        return [
            $this->merge(
                Arr::only(parent::toArray($request), [
                    'full_name',
                    'status',
                    'phone',
                    'email',
                    'id',
                    'reg_code'
                ],)
            ),
            'country_code' => $phone_code,
            'last_login' => $this->getLastLogin($this->last_login),
            'enrollment_form_filled' => $this->enrollment_form_filled(
                $this->enrollment_form_filled_at
            ),
            'courses' => $this->courses($this->enrollments),
            'bootcamp' => $this->bootcamp($this->enrollments),
            'packages' => $this->getPackages($this->enrollments),
            'batches' => $this->batch($this->enrollments),
            'tags' => TagResource::collection($this->tags),
            'country_id' => $this->countryRelation?->only('id', 'name', 'phone_code'),
            'father_name' => $this->father_name,
            'gender' => $this->gender,
            'lms_id' => $this->lms_id,
            'date_of_birth' => $this->date_of_birth,
            'linked_in_link' => $this->linked_in_link,
            'country_code' => $this->countryRelation?->phone_code
        ];
    }

    private function getLastLogin($last_login)
    {
        if (!is_null($last_login)) {
            return date('Y-m-d H:i:s', strtotime($last_login));
        }

        return null;
    }

    /**
     * @param $enrollment_form_filled
     * @return string
     */
    protected function enrollment_form_filled($enrollment_form_filled): string
    {
        if (!is_null($enrollment_form_filled)) {
            return 'Y';
        }

        return 'N';
    }

    /**
     * @param $list
     * @return array
     */
    protected function courses($list): array
    {
        $enrollments = collect($list);
        $tree = collect([]);
        // First filter the enrollments where bootcamp is not null
        $enrollments
            ->where('bootcamp_name', null)
            ->where('package_id', null)
            ->map(function ($enrollment) use ($tree) {
                $tree->push([
                    'course_name' => $enrollment->course->course_name,
                    'course_batch' => $enrollment?->batch?->batch_date,
                    'enrollment_code_created_at' =>
                    $enrollment->enrollment_code_created_at,
                    'batch_assigner' => $enrollment->batchAssigner?->only([
                        'id',
                        'first_name',
                        'full_name',
                        'last_name'
                    ]),
                    'creator' => $enrollment->creator?->only([
                        'id',
                        'first_name',
                        'full_name',
                        'last_name'
                    ]),
                    'status' => $enrollment->status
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
                                'course_batch' =>
                                $enrollment?->batch?->batch_date,
                                'enrollment_code_created_at' =>
                                $enrollment->enrollment_code_created_at,
                                'status' => $enrollment->status,
                                'batch_assigner' => $enrollment->batchAssigner?->only(
                                    [
                                        'id',
                                        'first_name',
                                        'full_name',
                                        'last_name'
                                    ]
                                ),
                                'creator' => $enrollment->creator?->only([
                                    'id',
                                    'first_name',
                                    'full_name',
                                    'last_name'
                                ])
                            ]
                        ]
                    ]);
                } else {
                    $tree->map(function ($item, $key) use ($tree, $enrollment) {
                        if ($item['name'] === $enrollment->bootcamp_name) {
                            $newParentArray = collect($tree[$key]);
                            $newArray = collect($tree[$key]['courses']);
                            $newArray->push([
                                'course_name' =>
                                $enrollment->course->course_name,
                                'course_batch' =>
                                $enrollment?->batch?->batch_date,
                                'enrollment_code_created_at' =>
                                $enrollment->enrollment_code_created_at,
                                'status' => $enrollment->status,
                                'batch_assigner' => $enrollment->batchAssigner?->only(
                                    [
                                        'id',
                                        'first_name',
                                        'full_name',
                                        'last_name'
                                    ]
                                ),
                                'creator' => $enrollment->creator?->only([
                                    'id',
                                    'first_name',
                                    'full_name',
                                    'last_name'
                                ])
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
    protected function getPackages($enrollments): array
    {
        $collection = collect($enrollments);
        $tree = collect([]);
        $collection
            ->whereNotNull('package_id')
            ->map(function ($enrollment) use ($tree) {
                if (!$tree->flatten()->contains($enrollment->package->name)) {
                    $tree->push([
                        'name' => $enrollment->package->name,
                        'courses' => [
                            [
                                'course_name' =>
                                $enrollment->course->course_name,
                                'creator' => $enrollment->creator?->only([
                                    'id',
                                    'first_name',
                                    'full_name',
                                    'last_name'
                                ])
                            ]
                        ]
                    ]);
                } else {
                    $tree->map(function ($item, $key) use ($tree, $enrollment) {
                        if ($item['name'] === $enrollment->package->name) {
                            $newParentArray = collect($tree[$key]);
                            $newArray = collect($tree[$key]['courses']);
                            $newArray->push([
                                'course_name' =>
                                $enrollment->course->course_name,
                                'creator' => $enrollment->creator?->only([
                                    'id',
                                    'first_name',
                                    'full_name',
                                    'last_name'
                                ])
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
     * @param $list
     * @return array|null
     */
    protected function batch($list): ?array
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

        return !is_null($list) ? $tree->unique()->all() : null;
    }
}
