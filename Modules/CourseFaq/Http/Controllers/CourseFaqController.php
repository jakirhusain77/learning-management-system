<?php

namespace Modules\CourseFaq\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Entities\Course;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\CourseFaq\Http\Traits\CourseFaqTrait;
use Modules\CourseFaq\Http\Requests\Store;
use Modules\CourseFaq\Http\Requests\UpdateRequest;
use Modules\CourseFaq\Http\Resources\CourseFaqResource;
use Modules\CourseFaq\Repositories\Interfaces\CourseFaqRepositoryInterface;
use Spatie\Activitylog\Models\Activity;

class CourseFaqController extends Controller
{
    use CourseFaqTrait;

    private CourseFaqRepositoryInterface $courseFaqRepo;

    public function __construct(CourseFaqRepositoryInterface $courseFaqRepo)
    {
        $this->courseFaqRepo = $courseFaqRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return CourseFaqResource::collection(
            $this->courseFaqRepo->allWithSearch(
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->courseFaqRepo->allWithSearchWithOutPaginationCount(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $courseFaq = $this->courseFaqRepo->create(
            $request->only([
                'course_id',
                'question',
                'answer',
                'status',
                'created_by'
            ])
        );
        return $this->apiResponse(
            [
                'course_faq' => CourseFaqResource::make(
                    $this->courseFaqRepo->findById($courseFaq->id)
                )
            ],
            'Course Faq is created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateRequest $request, $id): JsonResponse
    {
        if (!($courseFaq = $this->courseFaqRepo->findById($id))) {
            return $this->apiResponse([], 'Course Faq Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);

        $this->courseFaqRepo->update(
            $id,
            $request->only(['question', 'answer', 'status', 'updated_by'])
        );
        return $this->apiResponse(
            [
                'course_faq' => CourseFaqResource::make($courseFaq->fresh())
            ],
            'Course Faq updated successfully'
        );
    }

    /**
     * @return JsonResponse|AnonymousResourceCollection
     */
    public function searchSpecificCourseFaqs()
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        if (!is_null(request('course_id'))) {
            return CourseFaqResource::collection(
                $this->courseFaqRepo->searchSpecificCourseFaqs(
                    request('course_id'),
                    ['*'],
                    $rows
                )
            )->additional([
                'meta' => [
                    'total' => $this->courseFaqRepo->searchSpecificCourseFaqsTotal(request('course_id')),
                    'range' => $this->calculateRangeForCourseFaqsCursor(request('course_id'), $rows)
                ]
            ]);
        }
        return $this->apiResponse(
            [],
            'Please provide course id in the parameters',
            'error',
            404
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->courseFaqRepo->findById($id)) {
            return $this->apiResponse([], 'Course Faq Not Found', 'error', 404);
        }
         
        $subject_id = $this->courseFaqRepo->findById($id);
        
        $this->courseFaqRepo->delete($id);
          // Create the activity log
                Activity::create([
                    'log_name' => 'Course Faq deleted',
                    'description' => 'Course Faq  deleted by ' . auth()->user()->first_name .' '.auth()->user()->last_name,
                    'subject_type' => CourseFaq::class,
                    'event' => 'Course Faq deleted successfully',
                    'causer_type' => User::class,
                    'subject_id' => $subject_id->id,
                    'causer_id' => auth()->user()->id,
                ]);
        //end Add logs 
        return $this->apiResponse([], 'Course Faq deleted successfully');
    }
}
