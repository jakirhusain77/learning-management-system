<?php

namespace Modules\StudentAssignment\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;

class AssignmentExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    // private StudentAssignmentRepositoryInterface $studentAssignmentRepo;

    public function __construct(
        // StudentAssignmentRepositoryInterface $studentAssignmentRepo
    ) {
        // $this->studentAssignmentRepo = $studentAssignmentRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        // return $this->studentAssignmentRepo->allWithSearchWithOutPagination(
        //     relations: ['enrollment', 'assignment']
        // );

        return StudentAssignment::query()
                ->when(
                    !is_null(request('course_batch_id')) &&
                        $this->checkCourseBatchIds(request('course_batch_id')),
                    fn(Builder $builder) => $builder->whereHas(
                        'enrollment',
                        function (Builder $query) {
                            $query->whereHas('batch', function (Builder $query) {
                                $query->whereIn('id', request('course_batch_id'));
                            });
                        }
                    )
                )
                ->when(
                    !is_null(request('course_id')) &&
                        $this->checkCourseIds(request('course_id')),
                    fn(Builder $builder) => $builder->whereHas(
                        'enrollment',
                        function (Builder $query) {
                            $query->whereHas('course', function (Builder $query) {
                                $query->whereIn('id', request('course_id'));
                            });
                        }
                    )
                )
                ->when(
                    !is_null(request('topic_id')) &&
                        $this->checkTopicIds(request('topic_id')),
                    fn(Builder $builder) => $builder->whereHas(
                        'assignment',
                        function (Builder $query) {
                            $query->whereHas('topic', function (Builder $query) {
                                $query->whereIn('id', request('topic_id'));
                            });
                        }
                    )
                )
                ->when(
                    request('date_from') && request('date_from') !== '',
                    function (Builder $builder) {
                        $dateFrom = Carbon::make(request('date_from'));
                        if (request('date_to') && request('date_to') !== '') {
                            $dateTo = Carbon::make(request('date_to'));
                            return $builder->whereBetween('created_at', [
                                $dateFrom,
                                $dateTo?->addDays()
                            ]);
                        }

                        return $builder->where('created_at', '>', $dateFrom);
                    }
                )
                ->when(
                    request('date_to') &&
                        request('date_to') !== '' &&
                        !request('date_from'),
                    fn(Builder $builder) => $builder->where(
                        'created_at',
                        '<',
                        Carbon::make(request('date_to'))->addDays()
                    )
                )
                ->when(
                    !is_null(request('status')) && request('status') != 6,
                    fn(Builder $builder) => $builder->where(
                        'status',
                        request('status')
                    )
                )
                ->when(
                    !is_null(request('status')) && request('status') == 6,
                    fn(Builder $builder) => $builder
                        ->where('submission_last_date', '<', date('Y-m-d'))
                        ->where('submit_counter', 0)
                )
                ->when(
                    request('search') && request('search') !== '',
                    fn(Builder $builder) => $builder
                        ->whereRelation(
                            'enrollment',
                            'enrollment_code',
                            'LIKE',
                            request('search') . '%'
                        )
                        ->orWhereHas('enrollment', function ($query) {
                            $query->whereRelation(
                                'student',
                                'full_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            );
                        })
                        ->orWhereHas('enrollment', function ($query) {
                            $query->whereRelation(
                                'course',
                                'course_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            );
                        })
                        ->orWhereHas('assignment', function ($query) {
                            $query->whereRelation(
                                'topic',
                                'title',
                                'LIKE',
                                '%' . request('search') . '%'
                            );
                        })
                )
            ->with(['enrollment', 'assignment'])
            ->latest()
            ->get();

    }

    public function headings(): array
    {
        return [
            'Enrollment Code',
            'Student Name',
            'Course Name',
            'Topic',
            'Batch',
            'Status'
        ];
    }

    public function map($studentAssignment): array
    {
        $status = $this->checkTheStatus($studentAssignment->status, $studentAssignment->submit_counter, $studentAssignment->submission_last_date);
        return [
            $studentAssignment->enrollment->enrollment_code,
            $studentAssignment->enrollment->student->full_name,
            $studentAssignment->enrollment->course->course_name,
            $studentAssignment->assignment->topic->title,
            $studentAssignment->enrollment->batch?->batch_date,
            $status
        ];
    }

    private function checkTheStatus(
        $status,
        $submitCounter,
        $submission_last_date
    ): string {
        if (
            $submitCounter === 0 &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'Expired';
        }
        if (
            $status !== StudentAssignment::STATUS_SUBMITTED &&
            $status !== StudentAssignment::STATUS_EVALUATED &&
            now()->gt(Carbon::make($submission_last_date))
        ) {
            return 'Expired';
        }
        
        if ($status === StudentAssignment::STATUS_SUBMITTED) {
            return 'Submitted';
        }

        if ($status === StudentAssignment::STATUS_EVALUATED) {
            return 'Evaluated';
        }

        return 'Pending';
    }

    private function checkCourseBatchIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:course_batches,id']],
            [
                'ids.array' => 'Course batches id should be an array',
                'ids.*.exists' => 'Id should exist in the course batches'
            ]
        )->validate();

        return true;
    }

    private function checkCourseIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:courses,id']],
            [
                'ids.array' => 'Course id should be an array',
                'ids.*.exists' => 'Id should exist in the courses'
            ]
        )->validate();

        return true;
    }

    private function checkTopicIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:topics,id']],
            [
                'ids.array' => 'Topics id should be an array',
                'ids.*.exists' => 'Id should exist in the topics'
            ]
        )->validate();

        return true;
    }
}
