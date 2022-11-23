<?php

namespace Modules\Bootcamp\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Bootcamp\Entities\BootcampBook;
use Modules\Bootcamp\Http\Resources\BootcampResource;
use Modules\Bootcamp\Repositories\Interfaces\BootcampRepositoryInterface;

class BootcampController extends Controller
{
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
                relations: ['books'],
                count: $rows
            )
        )->additional([
            'meta' => [
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function storeBootcampBooks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bootcamp_id' => ['required', 'exists:bootcamps,id', 'integer'],
            'books' => ['required', 'array'],
            'books.*.id' => [
                'required_with:books',
                'integer',
                'exists:books,id'
            ],
            'books.*.delivery_start_date' => [
                'required_with:books',
                'date',
                'date_format:Y-m-d'
            ]
        ]);

        DB::transaction(static function () use ($validated) {
            foreach ($validated['books'] as $item) {
                BootcampBook::query()->create([
                    'book_id' => $item['id'],
                    'bootcamp_id' => $validated['bootcamp_id'],
                    'delivery_start_date' => $item['delivery_start_date']
                ]);
            }
        });

        return apiResponse('', 'Books added to the bootcamp', statusCode: 201);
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
