<?php

namespace Modules\Course\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Course\Entities\CourseInstructorMapping;
use Modules\Course\Entities\MockQuestion;
use Modules\CourseCategory\Http\Resources\CourseCategoryResponse;
use Modules\CourseCriteria\Http\Resources\CourseCriteriaResourse;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {


        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'updated_at',
                    'deleted_at',
                    'updated_by',
                    'course_category_id',
                    'default_evaluator_id',
                    'default_instructor_id',
                    'instructor_id',
                    'student_coach_id',
                    'default_written_evaluator_id',
                    'freelance_id',
                    'placement_id',
                    'student_writing_coach_id',
                    'created_by',
                    'category',
                    'default_evaluator',
                    'default_writing_evaluator',
                    'default_instructor',
                    'creator',
                    'updater',
                    'freelancer',
                    'placement',
                    'student_writing_coach',
                    'student_coach',
                    'criteria',
                    'evaluators',
                    'mentors',
                    'instructors',
                    'assignments_count',
                    'enrollments_count',
                    'image_path',
                    'course_type',
                    'created_at'
                ])
            ),
            'created_at' => date(
                'Y-m-d h:i:s',
                strtotime($this->created_at)
            ),
            'no_of_assignments' => $this->assignments_count,
            'enrollments_count' => $this->enrollments_count,
            'evaluators' => CourseEvaluatorsMappingResource::collection(
                $this->evaluators
            ),
            'instructors' => $this->when($this->instructors->isNotEmpty(), function () {
                return $this->instructors->filter(function ($instructor) {
                    return is_null($instructor->deleted_at);
                })->map(function ($instructor) {
                    return [
                        'id' => $instructor->user->id,
                        'first_name' => $instructor->user->first_name,
                        'last_name' => $instructor->user->last_name,
                    ];
                });
            }, []),

            'mentors' => CourseMentorsMappingResource::collection(
                $this->mentors
            ),
            'category' => $this->category?->only('id', 'category_name'),
            'default_evaluator' => $this->defaultEvaluator?->only(
                'id',
                'first_name',
                'last_name'
            ),

            'default_written_evaluator' => $this->defaultWritingEvaluator?->only(
                'id',
                'first_name',
                'last_name'
            ),

            // 'created_by' => $this->creator?->only(
            //     'id',
            //     'first_name',
            //     'last_name'
            // ),
            // 'updated_by' => $this->updater?->only(
            //     'id',
            //     'first_name',
            //     'last_name'
            // ),
            'freelancer' => $this->freelancer?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'placement' => $this->placement?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'student_writing_coach' => $this->studentWritingCoach?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'student_coach' => $this->studentCoach?->only(
                'id',
                'first_name',
                'last_name'
            ),
            'criteria' => CourseCriteriaResourse::make($this->criteria),
            'question' => $this->mockQuestions()
        ];
    }

    public function mockQuestions()
    {
        $que = [];
        $questions = [];
        $questions = $this->mockQuestions;
        foreach ($questions as $question) {
            if ($question->status == 1) {
                $que[] = $question->question;
            }
        }
        return $que;
    }
}
