<?php

namespace Modules\Course\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Course\Http\Requests\Store;
use Modules\Course\Http\Requests\Update;
use Modules\Course\Http\Resources\CourseResource;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;

class CourseController extends Controller
{
    private CourseRepositoryInterface $courseRepo;

    public function __construct(CourseRepositoryInterface $courseRepo)
    {
        $this->courseRepo = $courseRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return CourseResource::collection($this->courseRepo->all());
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add([
            'created_by' => auth()->user()->id
        ]);
        $courseBatch = $this->courseRepo->create($request->all());
        return $this->apiResponse(
            ['course' => CourseResource::make($courseBatch)],
            'Course created successfully',
            statusCode: 201
        );
    }

    /**
     * @param Update $request
     * @param $id
     * @return JsonResponse
     */
    public function update(Update $request, $id): JsonResponse
    {
        if (!$this->courseRepo->findById($id)) {
            return $this->apiResponse([], 'Course Not Found', 'error', 404);
        }

        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->courseRepo->update($id, $request->all());
        return $this->apiResponse(
            [
                'course' => CourseResource::make(
                    $this->courseRepo->findById($id)
                )
            ],
            'Course updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->courseRepo->findById($id)) {
            return $this->apiResponse([], 'Course Not Found', 'error', 404);
        }
        $this->courseRepo->delete($id);
        return $this->apiResponse([], 'Course deleted successfully');
    }
}
