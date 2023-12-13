<?php

namespace Modules\CoursePlanType\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\CoursePlanType\Entities\CoursePlanType;
use Modules\CoursePlanType\Http\Requests\StoreCoursePlanTypeRequest;
use Modules\CoursePlanType\Http\Requests\UpdateCoursePlanTypeRequest;
use Modules\CoursePlanType\Http\Resources\CoursePlanTypeResource;
use Modules\CoursePlanType\Repositories\Interfaces\CoursePlanTypeRepositoryInterface;

class CoursePlanTypeController extends Controller
{
    private CoursePlanTypeRepositoryInterface $coursePlanTypeRepo;

    public function __construct(
        CoursePlanTypeRepositoryInterface $coursePlanTypeRepo
    ) {
        $this->coursePlanTypeRepo = $coursePlanTypeRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return CoursePlanTypeResource::collection(
            $this->coursePlanTypeRepo->all()
        );
    }

    /**
     * @param StoreCoursePlanTypeRequest $request
     * @return JsonResponse
     */
    public function store(StoreCoursePlanTypeRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);

        $coursePlanType = $this->coursePlanTypeRepo->create(
            $request->only('name', 'created_by')
        );

        return $this->apiResponse(
            [
                'course_plan_type' => CoursePlanTypeResource::make(
                    $this->coursePlanTypeRepo->findById($coursePlanType->id)
                )
            ],
            'Course plan type created successfully',
            statusCode: 201
        );
    }

    public function update(UpdateCoursePlanTypeRequest $request, $id)
    {
        if (!$this->coursePlanTypeRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Course plan type Not Found',
                'error',
                404
            );
        }
        $request->request->add(['updated_by' => auth()->user()->id]);

        $this->coursePlanTypeRepo->update(
            $id,
            $request->only('name', 'updated_by')
        );

        return $this->apiResponse(
            [
                'course_plan_type' => CoursePlanTypeResource::make(
                    $this->coursePlanTypeRepo->findById($id)
                )
            ],
            'Course plan type updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->coursePlanTypeRepo->findById($id)) {
            return $this->apiResponse(
                [],
                'Course plan type Not Found',
                'error',
                404
            );
        }

        $actionBy = auth()->user();
        $coursePlanT = $this->coursePlanTypeRepo->findById($id);
        activity()
            ->on($coursePlanT)
            ->by($actionBy)
            ->withProperties([
                'course_criteria_id' => $coursePlanT->id
            ])
            ->event('Course plan type Deleted')
            ->log('Course Plan Type');

        $this->coursePlanTypeRepo->delete($id);
        return $this->apiResponse([], 'Course plan type deleted successfully');
    }
}
