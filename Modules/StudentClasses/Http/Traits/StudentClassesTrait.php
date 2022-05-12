<?php

namespace Modules\StudentClasses\Http\Traits;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel;
use Modules\StudentClasses\Http\Resources\ClassDetailsResource;
use Modules\StudentClasses\Repositories\Interfaces\StudentClassesRepositoryInterface;

trait StudentClassesTrait
{
    
    private StudentClassesRepositoryInterface $studentClassesRepo;

    public function __construct(StudentClassesRepositoryInterface $studentClassesRepo) {
       $this->studentClassesRepo = $studentClassesRepo;
    }

    public function getAllClass()
    {
        return ClassDetailsResource::collection($this->studentClassesRepo->getAllClass(auth()->user()->id));
    }

    public function getAllClassByCourse($course_id)
    {
        return ClassDetailsResource::collection($this->studentClassesRepo->getAllClassByCourse(auth()->user()->id,$course_id));
    }

    public function getAllClassByDate($date)
    {
        return ClassDetailsResource::collection($this->studentClassesRepo->getAllClassByDate(auth()->user()->id,Carbon::parse($date)->format('Y-m-d')));
    }
    
}
