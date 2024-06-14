<?php

namespace Modules\Course\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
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
         $questions=[];
        
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'updated_at',
                    'deleted_at',
                    'updated_by',
                    'course_category_id',
                    'default_evaluator_id',
                    'student_coach_id',
                    'default_written_evaluator_id',
                    'freelance_id',
                    'placement_id',
                    'student_writing_coach_id',
                    'created_by',
                    'category',
                    'default_evaluator',
                    'default_writing_evaluator',
                    'creator',
                    'updater',
                    'freelancer',
                    'placement',
                    'student_writing_coach',
                    'student_coach',
                    'criteria',
                    'evaluators',
                    'mentors',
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
             'question'=> $this->mockQuestions()
        ];
        
    }

    public function getQuestion()
    {

        $query = MockQuestion::where('status', 1)
            ->select('question');

        // If a specific course ID is provided, add the filter
        // if ($courseId) {
        //     $query->where('course_id', $courseId);
        // }

        // Fetch and group questions by course_id
        // $questions = $query->get()->groupBy('course_id');

        // Prepare the response data
        $response = [];
        foreach ($query as $courseId => $courseQuestions) {
            $response = $courseQuestions->pluck('question');
        }
         return $response;
        // Return the JSON response
        // return $this->apiResponse(
        //     ['question' => $response],
        //     'question fetched successfully',
        //     statusCode: 201
        // );
    }

    public function mockQuestions()
    {   $que=[];
        $questions=$this->mockQuestions;
        foreach($questions as $question)
        {
            $que[]=$question->question;
        }
        return $que;
    }
}
