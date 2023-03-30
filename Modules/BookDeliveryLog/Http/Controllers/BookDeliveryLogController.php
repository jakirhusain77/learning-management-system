<?php

namespace Modules\BookDeliveryLog\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\BookDeliveryLog\Http\Resources\BookDeliveryLogResource;
use Modules\BookDeliveryLog\Http\Traits\BookDeliveryLogTrait;
use Modules\BookDeliveryLog\Repositories\Interfaces\BookDeliveryLogRepositoryInterface;

class BookDeliveryLogController extends Controller
{
    use BookDeliveryLogTrait;

    public function __construct(
        private BookDeliveryLogRepositoryInterface $bookDeliveryLogRepo
    ) {
    }

    public function index()
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return BookDeliveryLogResource::collection(
            $this->bookDeliveryLogRepo->allWithSearch(['*'], [], $rows)
        )->additional([
            'meta' => [
                'total' => $this->bookDeliveryLogRepo->allWithTotalSearch(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    public function manualOrder(Request $request)
    {
        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => [
                'required_with:ids',
                'integer',
                'exists:book_delivery_log,id'
            ],
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'comment' => ['required', 'string']
        ]);

        BookDeliveryLog::query()
            ->whereIn('id', $request->ids)
            ->update([
                'is_sent' => BookDeliveryLog::SENT,
                'is_deliverable' => BookDeliveryLog::DELIVERABLE,
                'sent_on' => $request->date,
                'comment' => $request->comment,
                'generation_type' => BookDeliveryLog::MANUAL,
                'updated_by' => auth()->user()->id
            ]);

        return apiResponse('', 'Hard copy logs manual update successfully.');
    }
}
