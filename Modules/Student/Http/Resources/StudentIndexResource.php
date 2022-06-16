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
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    'created_by',
                    'updated_by'
                ])
            ),
            'enrollment_form_filled' => 'N',
            'courses' => $this->courses($this->enrollments),
            'bootcamp' => $this->bootcamp($this->enrollments),
            'packages' => EnrollmentsForStudentResource::collection(
                $this->customizeEnrollments($this->enrollments)
            ),
            'batches' => $this->batch($this->enrollments),
            'tags' => TagResource::collection($this->tags),
            'creator' => $this->creator?->only('id', 'first_name', 'last_name'),
            'updater' => $this->updater?->only('id', 'first_name', 'last_name')
        ];
    }

    protected function courses($list)
    {
        $enrollments = collect($list);
        $tree = collect([]);
        // First filter the enrollments where bootcamp is not null
        $enrollments->map(function ($enrollment) use ($tree) {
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
                                'course_batch' => $enrollment?->batch
                                    ->batch_date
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
        return $collection->unique('package_id')->all();
    }
}
