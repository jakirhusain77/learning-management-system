<?php

namespace Modules\CourseFaq\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\CourseFaq\Http\Requests\Store;
use Modules\CourseFaq\Http\Resources\CourseFaqResource;
use Modules\CourseFaq\Repositories\Interfaces\CourseFaqRepositoryInterface;
use project\Controller\TodoController;

class CourseFaqController extends Controller
{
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
        return CourseFaqResource::collection($this->courseFaqRepo->all());
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $courseFaq = $this->courseFaqRepo->create($request->all());
        return $this->apiResponse(
            ['course_faq' => CourseFaqResource::make($courseFaq)],
            'Course Faq is created successfully',
            statusCode: 201
        );
    }

    /**
     * @param Store $request
     * @param $id
     * @return JsonResponse
     */
    public function update(Store $request, $id)
    {
        if (!$this->courseFaqRepo->findById($id)) {
            return $this->apiResponse([], 'Course Faq Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);

        $this->courseFaqRepo->update($id, $request->all());
        return $this->apiResponse(
            [
                'course_faq' => CourseFaqResource::make(
                    $this->courseFaqRepo->findById($id)
                )
            ],
            'Course Faq updated successfully'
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
        $this->courseFaqRepo->delete($id);
        return $this->apiResponse([], 'Course Faq deleted successfully');
    }
}
