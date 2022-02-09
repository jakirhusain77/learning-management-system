<?php

namespace Modules\Package\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Package\Http\Requests\Store;
use Modules\Package\Http\Requests\Update;
use Modules\Package\Http\Resources\PackageResource;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;

class PackageController extends Controller
{
    private PackageRepositoryInterface $packageRepo;

    public function __construct(PackageRepositoryInterface $packageRepo)
    {
        $this->packageRepo = $packageRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return PackageResource::collection($this->packageRepo->all());
    }

    /**
     * @param Store $request
     * @return JsonResponse
     */
    public function store(Store $request): JsonResponse
    {
        $package = $this->packageRepo->create($request->validated());
        return $this->apiResponse(
            ['package' => PackageResource::make($package)],
            'Package is created successfully',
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
        if (!$this->packageRepo->findById($id)) {
            return $this->apiResponse([], 'Package Not Found', 'error', 404);
        }
        $this->packageRepo->update($id, $request->validated());
        return $this->apiResponse(
            [
                'package' => PackageResource::make(
                    $this->packageRepo->findById($id)
                )
            ],
            'Package updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->packageRepo->findById($id)) {
            return $this->apiResponse([], 'Package Not Found', 'error', 404);
        }
        $this->packageRepo->delete($id);
        return $this->apiResponse([], 'Package deleted successfully');
    }
}
