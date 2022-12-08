<?php

namespace Modules\Bootcamp\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\Bootcamp\Http\Resources\BootcampResource;
use Modules\Bootcamp\Http\Traits\BootcampBooksTrait;
use Modules\Bootcamp\Repositories\Interfaces\BootcampRepositoryInterface;

class BootcampController extends Controller
{
    use BootcampBooksTrait;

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
}
