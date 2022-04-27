<?php

namespace Modules\StudentResults\Http\Controllers;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\StudentResults\Http\Resources\StudentResultResource;
use Modules\StudentResults\Repositories\Interfaces\StudentResultsRepositoryInterface;

class StudentResultsController extends Controller
{
   private StudentResultsRepositoryInterface $studentResultRepo;

   public function __construct(StudentResultsRepositoryInterface $studentResultRepo)
   {
       $this->studentResultRepo =$studentResultRepo;
   }  
  
    /**
     * @param $student_id
     * @param $course_id
     * @param $batch_id
     * @return AnonymousResourceCollection
     */
    public function index($student_id,$course_id,$batch_id): AnonymousResourceCollection
    {
        return StudentResultResource::collection($this->studentResultRepo->allWithSearch($student_id,$course_id,$batch_id));
    }

   
}
