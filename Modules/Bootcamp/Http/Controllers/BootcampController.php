<?php

namespace Modules\Bootcamp\Http\Controllers;

use App\Http\Traits\ActivityLog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller;
use Modules\Bootcamp\Http\Resources\BootcampResource;
use Modules\Bootcamp\Http\Traits\BootcampBooksTrait;
use Modules\Bootcamp\Repositories\Interfaces\BootcampRepositoryInterface;
use Modules\Bootcamp\Jobs\BootcampBookMasterCSVDownload;

class BootcampController extends Controller
{
    use BootcampBooksTrait;
    use ActivityLog;

    public function __construct(
        protected BootcampRepositoryInterface $bootcampRepo
    ) {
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

        return BootcampResource::collection(
            $this->bootcampRepo->allWithSearch(
                relations: ['booksMapping.book'],
                count: $rows
            )
        )->additional([
            'meta' => [
                'range' => $this->calculateRangeForCursor($rows),
                'total' => $this->bootcampRepo->allWithSearchWithOutPaginationCount()
            ]
        ]);
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->bootcampRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->bootcampRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->bootcampRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();
        BootcampBookMasterCSVDownload::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');
        return apiResponse('', 'Bootcamp Book-master Csv file exporting started');
    }
}
