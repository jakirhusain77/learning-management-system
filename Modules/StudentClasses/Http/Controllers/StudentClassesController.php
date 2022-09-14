<?php

namespace Modules\StudentClasses\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\StudentClasses\Http\Resources\StudentClassesResource;
use Modules\StudentClasses\Http\Traits\StudentClassesTrait;

class StudentClassesController extends Controller
{
    use StudentClassesTrait;

    /**
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int)request('rows');
        }

        $query = ClassOccurranceDate::query()
            ->whereRelation(
                'classParticipants',
                'student_id',
                '=',
                auth('student')->user()->id
            )
            ->whereRelation(
                'classes',
                fn(Builder $builder) => $builder->where(
                    'status',
                    Classes::ONN
                )
            )
            ->when(
                !is_null(request('date')),
                fn(Builder $builder) => $builder->whereDate('class_start', request('date'))
            )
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
                        )->orWhereHas(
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
            ->with(
                [
                    'classes',
                    'classes.classPackage.package',
                    'classes.classCourse.course',
                    'classes.classCourse.classCourseBatch.batch',
                    'classParticipants'
                ]
            );

        return response()->json([
            'status' => 'success',
            'data' => StudentClassesResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->count(),
                'current' => request('page') ?? 1,
                'perPage' => $rows
            ]
        ]);
    }


    /**
     * @param ClassOccurranceDate $classOccurrenceDate
     * @return JsonResponse
     */
    public function show(ClassOccurranceDate $classOccurrenceDate): JsonResponse
    {
        $classOccurrenceDate->load(
            [
                'classes.classExpert',
                'classes.classHost',
                'classes.classTopicAndType',
                'classes.classPackage.package',
                'classes.classCourse.course',
                'classes.classCourse.classCourseBatch.batch',
                'classParticipants'
            ]
        );
        return response()->json([
            'status' => 'success',
            'data' => [
                "classId" => $classOccurrenceDate->id,
                "className" => $classOccurrenceDate->classes->class_name,
                "classStart" => $classOccurrenceDate->class_start,
                "topic" => $classOccurrenceDate->classes
                    ->classTopicAndType
                    ->map(function ($topic) {
                        return [
                            'topicId' => $topic->id,
                            'topicName' => $topic->topic,
                        ];
                    })->toArray(),
                "recommendedReading" => $classOccurrenceDate->classes->recommended_reading,
                "duration" => $classOccurrenceDate->classes->duration,
                "classLink" => $classOccurrenceDate->classes->zoom_join_url,
                "attendance" => $classOccurrenceDate->classParticipants
                    ->where('student_id', auth('student')->user()->id)
                    ->first()->is_attended,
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
                "package" => $classOccurrenceDate->classes->classPackage->map(function ($package) {
                    return [
                        'id' => $package->package->id,
                        'name' => $package->package->name,
                    ];
                })->toArray(),
                "Expert" => $classOccurrenceDate->classes
                    ->classExpert->map(function ($expert) {
                        return [
                            'name' => $expert->expert_name,
                            'email' => $expert->expert_email,
                            'linkedin' => $expert->linkedin
                        ];
                    })->toArray(),
                "host" => $classOccurrenceDate->classes
                    ->classHost->map(function ($host) {
                        return [
                            'name' => $host->host_name,
                            'email' => $host->host_email,
                            'linkedin' => $host->linkedin
                        ];
                    })->toArray()
            ]
        ]);
    }

    public function scheduleDate()
    {
        return response()->json(['status' => 'success',
                'data' => ClassOccurranceDate::query()->whereRelation(
                    'classParticipants',
                    'student_id',
                    '=',
                    auth('student')->user()->id
                )
                    ->whereRelation(
                        'classes',
                        fn(Builder $builder) => $builder->where(
                            'status',
                            Classes::ONN
                        )
                    )->when(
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
                    ->groupBy(['class_start'])
                    ->get('class_start')->pluck('class_start')
            ]
        );
    }
}
