<?php

namespace Modules\StudentBookACall\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentBookACall\Transformers\InstructorResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Maatwebsite\Excel\Excel;
use Modules\StudentBookACall\Http\Traits\InstructorTrait;
use Modules\StudentBookACall\Repositories\Interfaces\InstructorRepositoryInterface;

class InstructorController extends Controller
{
    use InstructorTrait;

    public function __construct(
        protected InstructorRepositoryInterface $instructorRepository,
        protected Excel $excel
    ) {
    }
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return InstructorResource::collection(
            $this->instructorRepository->allWithSearch(
                ['*'],
                ['instructor_results'],
                $rows
            )
        )->additional([
            'meta' => [
                'total_instructor' => $this->instructorRepository->totalInstructors(),
                'total_active_instructor' => $this->instructorRepository->totalActiveInstructors(),
                'total_deactive_instructor' => $this->instructorRepository->totalDeactiveInstructors(),

                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        return view('studentbookacall::create');
    }
}
