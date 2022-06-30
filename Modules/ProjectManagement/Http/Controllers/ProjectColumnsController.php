<?php

namespace Modules\ProjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Requests\Columns\StoreProjectColumnRequest;
use Modules\ProjectManagement\Http\Requests\Columns\UpdateProjectColumnPositionRequest;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;

class ProjectColumnsController extends Controller
{
    use kanboardTrait;

    /**
     * Project Columns Methods
     */
    /**
     * @param Project $project
     * @return JsonResponse
     * @throws RequestException
     */
    public function index(Project $project): JsonResponse
    {
        return apiResponse([
            'columns' => $this->getColumns($project->kan_project_id)->json(
                'result'
            )
        ]);
    }

    public function columnsArray(Project $project)
    {
        $collection = collect($this->getColumns($project->kan_project_id)->json('result'))->whereIn('id', request('columns'));

        return apiResponse([
            'columns' => $collection
        ]);
    }

    /**
     * @param StoreProjectColumnRequest $request
     * @param Project $project
     * @return JsonResponse
     * @throws RequestException
     */
    public function store(
        StoreProjectColumnRequest $request,
        Project $project
    ): JsonResponse {
        $this->addColumn($request->get('name'), $project->kan_project_id);

        return apiResponse(
            '',
            'Column added successfully to the project',
            statusCode: 201
        );
    }

    /**
     * @param StoreProjectColumnRequest $request
     * @param Project $project
     * @param $columnId
     * @return JsonResponse
     * @throws RequestException
     */
    public function update(
        StoreProjectColumnRequest $request,
        Project $project,
        $columnId
    ): JsonResponse {
        $this->updateColumn($request->get('name'), $columnId);

        return apiResponse('', 'Project Column updated successfully');
    }

    /**
     * @param UpdateProjectColumnPositionRequest $request
     * @param Project $project
     * @param $columnId
     * @return JsonResponse
     * @throws RequestException
     */
    public function changePosition(
        UpdateProjectColumnPositionRequest $request,
        Project $project,
        $columnId
    ): JsonResponse {
        $this->changeColumnPosition(
            $project->kan_project_id,
            $columnId,
            $request->get('position')
        );

        return apiResponse('', 'Project Column position updated successfully');
    }

    /**
     * @param Project $project
     * @param $columnId
     * @return JsonResponse
     * @throws RequestException
     */
    public function destroy(Project $project, $columnId): JsonResponse
    {
        $this->removeColumn($columnId);

        return apiResponse('', 'Column removed from the project successfully');
    }
}
