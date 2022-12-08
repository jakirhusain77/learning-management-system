<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Illuminate\Http\JsonResponse;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Course\Entities\Course;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\LawSikho\Http\Requests\BootcampRequest;
use Modules\LawSikho\Http\Requests\UpdateCourseRequest;
use Modules\LawSikho\Http\Resources\BootcampResource;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;
use Str;
use Throwable;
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
        return apiResponse(
            [
                'course' => CourseResource::make($course->fresh())
            ],
            'Course updated successfully'
        );
    }

    public function bootcamp_from_lawsikho(BootcampRequest $request)
    {
        $bootcamp = Bootcamp::find($request->id);
        if($bootcamp){
            $bootcamp->update(
                $request->only(
                    'name',
                )
            );
            return apiResponse(
                [
                    'bootcamp' => BootcampResource::make($bootcamp->fresh())
                ],
                'Bootcamp updated Successfully'
            );
        } else{
            $bootcamp = new Bootcamp();
            $bootcamp->id = $request->id;
            $bootcamp->name = $request->name;
            $bootcamp->save();

            return apiResponse(
                [
                    'bootcamp' => BootcampResource::make($bootcamp->fresh())
                ],
                'Bootcamp Added Successfully'
            );
        }
    }
}
