<?php

namespace Modules\BookDeliveryLog\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\BookDeliveryLog\Http\Resources\BookDeliveryLogResource;
use Modules\BookDeliveryLog\Http\Traits\BookDeliveryLogTrait;
use Modules\BookDeliveryLog\Repositories\Interfaces\BookDeliveryLogRepositoryInterface;

class BookDeliveryLogController extends Controller
{
    use BookDeliveryLogTrait;
    
    public function __construct(
        private BookDeliveryLogRepositoryInterface $bookDeliveryLogRepo,
    ) {
    }

    public function index()
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return BookDeliveryLogResource::collection(
            $this->bookDeliveryLogRepo->allWithSearch(
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->bookDeliveryLogRepo->allWithTotalSearch(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }
}
