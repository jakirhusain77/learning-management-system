<?php

namespace Modules\CourseCriteria\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Modules\CourseCriteria\Repositories\Interfaces\CourseCriteriaRepositoryInterface;

trait CourseCriteriaTrait
{
    private CourseCriteriaRepositoryInterface $courseCriteriaRepo;

    public function __construct(
        CourseCriteriaRepositoryInterface $courseCriteriaRepo
    ) {
        $this->courseCriteriaRepo = $courseCriteriaRepo;
    }

    /**
     * @param $request
     * @return Model
     */
    public function createCourseCriteria($request): Model
    {
        return $this->courseCriteriaRepo->create(
            $request->only([
                'course_id',
                'minimum_exercises',
                'each_exercises_marks',
                'min_attempt_exercises_percent',
                'no_writing_assignments',
                'writing_assignments_marks',
                'lms_mcq',
                'pass_marks_needed_percent',
                'pass_marks_needed',
                'total_marks'
            ])
        );
    }

    /**
     * @param $request
     * @param $id
     * @return void
     */
    public function updateCourseCriteria($request, $id): void
    {
        $this->courseCriteriaRepo->update(
            $id,
            $request
                ->safe()
                ->only([
                    'minimum_exercises',
                    'each_exercises_marks',
                    'min_attempt_exercises_percent',
                    'no_writing_assignments',
                    'writing_assignments_marks',
                    'lms_mcq',
                    'pass_marks_needed_percent',
                    'pass_marks_needed',
                    'total_marks'
                ])
        );
    }
}
