<?php

namespace Modules\LawSikho\Http\Traits;

use App\Models\User;
use DB;
use Illuminate\Http\JsonResponse;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Resources\CourseResource;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\LawSikho\Http\Requests\BootcampRequest;
use Modules\LawSikho\Http\Requests\UpdateCourseRequest;
use Modules\LawSikho\Http\Resources\BootcampResource;
use Modules\LawSikho\Http\Resources\BootcampWrittenCourseResource;

trait CourseTrait
{
    public function course_category()
    {
        return CourseCategory::all('id', 'category_name', 'status');
    }

    /**
     * @return JsonResponse
     */
    public function written_assignment_course(): JsonResponse
    {
        return response()->json([
            'data' => BootcampWrittenCourseResource::collection(
                Course::query()
                    ->select('id', 'course_name')
                    ->where('status', Course::STATUS_ACTIVE)
                    ->where('course_type', Course::BOOTCAMP_COURSE)
                    ->get()
            ),
            'error' => null,
            'status' => 1
        ]);
    }

    public function update_course(UpdateCourseRequest $request)
    {
        if (auth()->user()) {
            $request->request->add(['updated_by' => auth()->user()->id]);
        } else {
            $request->request->add(['updated_by' => null]);
        }
        $course = Course::find($request->course_id);

        DB::transaction(function () use ($course, $request) {
            $course->update(
                $request->only(
                    'status',
                    'course_name',
                    'course_category_id',
                    'duration_days',
                    'default_evaluator_id',
                    'default_written_evaluator_id',
                    'student_coach_id',
                    'student_writing_coach_id',
                    'freelance_id',
                    'placement_id',
                    'updated_by'
                )
            );
        });
        $causer_id = User::find(3); // For Lawsikho we are using the user id value to 3
        activity()
            ->on($course)
            ->by($causer_id)
            ->withProperties([
                'course_name' => $course->course_name,
                'category_name' => $course->category->category_name,
                'default_subjective_evaluator' => $course->defaultEvaluator
                    ?->first_name,
                'default_written_evaluator' => $course->defaultWritingEvaluator
                    ?->first_name,
                'duration_days' => $course->duration_days,
                'evaluator' => $course->user?->first_name
            ])
            ->event(
                'Course Updated'
            )->log("The course has been updated by Lawsikho,
            course details was [ Course Name: {$course->course_name},
            Course Category: {$course->category->category_name},
            Duration Days: {$course->duration_days}
             Default Subjective Evaluator: {$course->defaultEvaluator?->first_name},
             Default Written Evaluator: {$course->defaultWritingEvaluator?->first_name},
             Evaluator:{$course->user?->first_name}]");

        return apiResponse(
            [
                'course' => CourseResource::make($course->fresh())
            ],
            'Course updated successfully'
        );
    }

    /**
     * @param BootcampRequest $request
     * @return JsonResponse
     */
    public function bootcamp_from_lawsikho(
        BootcampRequest $request
    ): JsonResponse {
        $bootcamp = Bootcamp::query()->find($request->id);
        if ($bootcamp) {
            $bootcamp->update($request->only('name'));
            return apiResponse(
                [
                    'bootcamp' => BootcampResource::make($bootcamp->fresh())
                ],
                'Bootcamp updated Successfully'
            );
        }

        $bootcamp = Bootcamp::query()->create([
            'id' => $request->id,
            'name' => $request->name
        ]);

        return apiResponse(
            [
                'bootcamp' => BootcampResource::make($bootcamp->fresh())
            ],
            'Bootcamp Added Successfully'
        );
    }
}
