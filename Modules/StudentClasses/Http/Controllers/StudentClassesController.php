<?php

namespace Modules\StudentClasses\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentClasses\Http\Traits\StudentClassesTrait;

class StudentClassesController extends Controller
{
    use StudentClassesTrait;

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'date' => ['required', 'date', 'date_format:d-m-Y']
        ]);

        $student = auth('student')->user();

        $studentBatches = $student
            ->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->where('status', '!=', Enrollment::PENDING)
            ->select(['student_id', 'batch_id', 'course_id'])
            ->whereNotNull('batch_id');
        $studentPackages = $student
            ->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->where('status', '!=', Enrollment::PENDING)
            ->select(['student_id', 'package_id'])
            ->whereNotNull('package_id');

        $date = Carbon::make($request->input('date'));
        $dateForClassChecking = $date?->format('Y-m-d');
        $startDate = $date?->startOfMonth()->format('Y-m-d');
        $endDate = $date
            ?->endOfMonth()
            ->addDay()
            ->format('Y-m-d');

        $query = ClassOccurranceDate::query()
            ->whereRelation(
                'classParticipants',
                'student_id',
                '=',
                $student->id
            )
            ->whereHas('classes', function (Builder $builder) use (
                $studentPackages,
                $studentBatches
            ) {
                $builder
                    ->where('status', Classes::ONN)
                    ->whereHas('classCourse', function (Builder $builder) use (
                        $studentBatches
                    ) {
                        $builder
                            ->whereIn(
                                'course_id',
                                $studentBatches
                                    ->pluck('course_id')
                                    ->unique()
                                    ->values()
                                    ->toArray()
                            )
                            ->whereHas('classCourseBatch', function (
                                Builder $builder
                            ) use ($studentBatches) {
                                $builder->whereIn(
                                    'batch_id',
                                    $studentBatches
                                        ->pluck('batch_id')
                                        ->unique()
                                        ->values()
                                        ->toArray()
                                );
                            });
                    })
                    ->orWhereHas('classPackage', function (
                        Builder $builder
                    ) use ($studentPackages) {
                        $builder->whereIn(
                            'package_id',
                            $studentPackages
                                ->pluck('package_id')
                                ->unique()
                                ->values()
                                ->toArray()
                        );
                    });
            })
            ->whereBetween('class_start', [$startDate, $endDate])
            ->orderBy('class_start')
            ->when(
                !is_null(request('courseId')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->whereRelation(
                        'classCourse',
                        'course_id',
                        '=',
                        request('courseId')
                    )
                )
            )
            ->when(
                !is_null(request('packageId')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classPackage',
                        fn(Builder $builder) => $builder->whereRelation(
                            'package',
                            'id',
                            '=',
                            request('packageId')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'classes',
                            'class_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereHas(
                                'classCourse',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereHas(
                                'classPackage',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'package',
                                    'name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                        );
                })
            )
            ->with([
                'classes',
                'classes.classPackage.package',
                'classes.classCourse.course',
                'classes.classCourse.classCourseBatch.batch',
                'classParticipants'
            ]);

        $data = collect($query->get());

        $dateHasClasses =
            $data
                ->filter(function ($item) use ($dateForClassChecking) {
                    return Carbon::make($item['class_start'])?->format(
                        'Y-m-d'
                    ) === $dateForClassChecking;
                })
                ->count() > 0;

        return response()->json([
            'status' => 'success',
            'data' => $data
                ->map(function ($item, $key) use (
                    $studentPackages,
                    $studentBatches,
                    $dateHasClasses,
                    $data,
                    $dateForClassChecking
                ) {
                    $classStartDate = Carbon::make($item->class_start);
                    return [
                        'date' => $classStartDate?->format('d-m-Y'),
                        'expand' => $this->checkClassExpandability(
                            $dateHasClasses,
                            (int) $key,
                            $classStartDate?->format('Y-m-d'),
                            $dateForClassChecking
                        ),

                        // filter all classes with the class_start
                        'classes' => $data
                            ->filter(function ($value) use ($classStartDate) {
                                return Carbon::make(
                                    $value['class_start']
                                )?->format('Y-m-d') ===
                                    $classStartDate?->format('Y-m-d');
                            })
                            ->map(function ($filteredItem) use (
                                $studentPackages,
                                $studentBatches
                            ) {
                                return [
                                    'classId' => $filteredItem->id, // occurrence id
                                    'className' =>
                                        $filteredItem->classes->class_name, // occurrence -> class -> name
                                    'classStart' => $filteredItem->class_start, // occurrence -> class_start
                                    'classOver' => Carbon::make(
                                        $filteredItem->class_start
                                    )->greaterThan(Carbon::now())
                                        ? 'N'
                                        : 'Y',
                                    'duration' =>
                                        $filteredItem->classes->duration, // occurrence -> class -> duration
                                    'classLink' =>
                                        $filteredItem->classes->zoom_join_url, // occurrence -> class -> zoom_join_url
                                    'attendance' =>
                                        $filteredItem->zoom_sync !==
                                        ClassOccurranceDate::SUCCESS
                                            ? 'P'
                                            : (is_null(
                                                $filteredItem->classParticipants
                                                    ->where(
                                                        'student_id',
                                                        auth('student')->user()
                                                            ->id
                                                    )
                                                    ->where('is_attended', 'Y')
                                                    ->first()?->is_attended
                                            )
                                                ? 'N'
                                                : 'Y'),
                                    'course_batch' => $filteredItem->classes->classCourse
                                        ->filter(function ($course) use (
                                            $studentBatches
                                        ) {
                                            return $studentBatches
                                                ->get()
                                                ->contains(function ($key) use (
                                                    $course
                                                ) {
                                                    return $key->course_id ===
                                                        $course->course_id;
                                                });
                                        })
                                        ->map(function ($course) use (
                                            $studentBatches
                                        ) {
                                            return [
                                                'courseId' =>
                                                    $course->course->id,
                                                'courseName' =>
                                                    $course->course
                                                        ->course_name,
                                                'batch' => $course->classCourseBatch
                                                    ->filter(function (
                                                        $batch
                                                    ) use ($studentBatches) {
                                                        return $studentBatches
                                                            ->get()
                                                            ->contains(
                                                                function (
                                                                    $key
                                                                ) use ($batch) {
                                                                    return $key->batch_id ===
                                                                        $batch
                                                                            ->batch
                                                                            ->id;
                                                                }
                                                            );
                                                    })
                                                    ->map(function ($batch) {
                                                        return [
                                                            'batchId' =>
                                                                $batch->batch
                                                                    ->id,
                                                            'batchName' =>
                                                                $batch->batch
                                                                    ->batch_date
                                                        ];
                                                    })
                                            ];
                                        })
                                        ->toArray(),
                                    'package' => $filteredItem->classes->classPackage
                                        ->filter(function ($package) use (
                                            $studentPackages
                                        ) {
                                            return $studentPackages
                                                ->get()
                                                ->contains(function ($key) use (
                                                    $package
                                                ) {
                                                    return $key->package_id ===
                                                        $package->package->id;
                                                });
                                        })
                                        ->map(function ($package) {
                                            return [
                                                'id' => $package->package->id,
                                                'name' =>
                                                    $package->package->name
                                            ];
                                        })
                                ];
                            })
                            ->values()
                            ->all()
                    ];
                })
                ->unique('date')
                ->values()
                ->all(),
            'meta' => [
                'total' => 0,
                'current' => 1,
                'perPage' => 0
            ]
        ]);
    }

    /**
     * @param bool $dateHasClasses
     * @param int $index
     * @param string $classStartDate
     * @param string $date
     * @return string
     */
    private function checkClassExpandability(
        bool $dateHasClasses,
        int $index,
        string $classStartDate,
        string $date
    ): string {
        if ($dateHasClasses === false && $index === 0) {
            return 'open';
        }

        if ($classStartDate === $date) {
            return 'open';
        }

        return 'close';
    }

    /**
     * @param ClassOccurranceDate $classOccurrenceDate
     * @return JsonResponse
     */
    public function show(ClassOccurranceDate $classOccurrenceDate): JsonResponse
    {
        $classOccurrenceDate->load([
            'classes.classExpert',
            'classes.classHost',
            'classes.classTopicAndType',
            'classes.classPackage.package',
            'classes.classCourse.course',
            'classes.classCourse.classCourseBatch.batch',
            'classParticipants'
        ]);
        return response()->json([
            'status' => 'success',
            'data' => [
                'classId' => $classOccurrenceDate->id,
                'className' => $classOccurrenceDate->classes->class_name,
                'classStart' => $classOccurrenceDate->class_start,
                'classOver' => Carbon::make(
                    $classOccurrenceDate->class_start
                )->greaterThan(Carbon::now())
                    ? 'N'
                    : 'Y',
                'topic' => $classOccurrenceDate->classes->classTopicAndType
                    ->map(function ($topic) {
                        return [
                            'topicId' => $topic->id,
                            'topicName' => $topic->topic
                        ];
                    })
                    ->toArray(),
                'recommendedReading' =>
                    $classOccurrenceDate->classes->recommended_reading,
                'duration' => $classOccurrenceDate->classes->duration,
                'classLink' => $classOccurrenceDate->classes->zoom_join_url,
                'attendance' =>
                    $classOccurrenceDate->zoom_sync !==
                    ClassOccurranceDate::SUCCESS
                        ? 'P'
                        : ($classOccurrenceDate->classParticipants
                            ->where('student_id', auth('student')->user()->id)
                            ->first() != null &&
                        $classOccurrenceDate->classParticipants
                            ->where('student_id', auth('student')->user()->id)
                            ->first()->is_attended != 'N'
                            ? 'Y'
                            : 'N'),
                'course_batch' => $classOccurrenceDate->classes->classCourse
                    ->map(function ($course) {
                        return [
                            'courseId' => $course->course->id,
                            'courseName' => $course->course->course_name,
                            'batch' => $course->classCourseBatch
                                ->map(function ($batch) {
                                    return [
                                        'batchId' => $batch->batch->id,
                                        'batchName' => $batch->batch->batch_date
                                    ];
                                })
                                ->toArray()
                        ];
                    })
                    ->toArray(),
                'package' => $classOccurrenceDate->classes->classPackage
                    ->map(function ($package) {
                        return [
                            'id' => $package->package->id,
                            'name' => $package->package->name
                        ];
                    })
                    ->toArray(),
                'Expert' => $classOccurrenceDate->classes->classExpert
                    ->map(function ($expert) {
                        return [
                            'name' => $expert->expert_name,
                            'email' => $expert->expert_email,
                            'linkedin' => $expert->linkedin
                        ];
                    })
                    ->toArray(),
                'host' => $classOccurrenceDate->classes->classHost
                    ->map(function ($host) {
                        return [
                            'name' => $host->host_name,
                            'email' => $host->host_email,
                            'linkedin' => $host->linkedin
                        ];
                    })
                    ->toArray()
            ]
        ]);
    }

    public function scheduleDate()
    {
        $student = auth('student')->user();

        $studentBatches = $student
            ->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->where('status', '!=', Enrollment::PENDING)
            ->select(['student_id', 'batch_id'])
            ->whereNotNull('batch_id');
        $studentPackages = $student
            ->enrollments()
            ->where('status', Enrollment::ACTIVE)
            ->where('status', '!=', Enrollment::PENDING)
            ->select(['student_id', 'package_id'])
            ->whereNotNull('package_id');

        return response()->json([
            'status' => 'success',
            'data' => ClassOccurranceDate::query()
                ->whereRelation(
                    'classParticipants',
                    'student_id',
                    '=',
                    $student->id
                )
                ->whereHas('classes', function (Builder $builder) use (
                    $studentPackages,
                    $studentBatches,
                    $student
                ) {
                    $builder
                        ->where('status', Classes::ONN)
                        ->whereHas('classCourse', function (
                            Builder $builder
                        ) use ($studentBatches, $student) {
                            $builder
                                ->whereIn(
                                    'course_id',
                                    $student
                                        ->enrollments()
                                        ->where(
                                            'status',
                                            '!=',
                                            Enrollment::PENDING
                                        )
                                        ->whereNotNull('batch_id')
                                        ->pluck('course_id')
                                        ->unique()
                                        ->values()
                                        ->toArray()
                                )
                                ->whereHas('classCourseBatch', function (
                                    Builder $builder
                                ) use ($studentBatches) {
                                    $builder->whereIn(
                                        'batch_id',
                                        $studentBatches
                                            ->pluck('batch_id')
                                            ->unique()
                                            ->values()
                                            ->toArray()
                                    );
                                });
                        })
                        ->orWhereHas('classPackage', function (
                            Builder $builder
                        ) use ($studentPackages) {
                            $builder->whereIn(
                                'package_id',
                                $studentPackages
                                    ->pluck('package_id')
                                    ->unique()
                                    ->values()
                                    ->toArray()
                            );
                        });
                })
                ->when(
                    !is_null(request('courseId')),
                    fn(Builder $builder) => $builder->whereHas(
                        'classes',
                        fn(Builder $builder) => $builder->whereRelation(
                            'classCourse',
                            'course_id',
                            '=',
                            request('courseId')
                        )
                    )
                )
                ->when(
                    !is_null(request('packageId')),
                    fn(Builder $builder) => $builder->whereHas(
                        'classes',
                        fn(Builder $builder) => $builder->WhereHas(
                            'classPackage',
                            fn(Builder $builder) => $builder->whereRelation(
                                'package',
                                'id',
                                '=',
                                request('packageId')
                            )
                        )
                    )
                )
                ->groupByRaw('date(class_start)')
                ->get('class_start')
                ->pluck('class_start')
        ]);
    }
}
