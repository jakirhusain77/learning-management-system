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
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Enrollment\Entities\Enrollment;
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
    
    public function getClassDetails($param)
    {
        $data = [];
        if($param == 'all'){
            $date = ClassOccurranceDate::query()
                    ->whereRelation(
                        'classes',
                        fn(Builder $builder) => $builder->whereRelation(
                           'classParticipants',
                           'student_id',
                           auth()->user()->id
                        )
                    )
                    ->whereRelation(
                        'classes',
                        'status',
                        Classes::ONN
                    )
                    ->get('class_start as date')
                    ->toArray();
            foreach($date as $val){
                $data[]=date('Y-m-d',strtotime($val['date']));
            }

            if($date){
                foreach($date as $val){
                    $data[]=date('Y-m-d',strtotime($val['date']));
                }     
            } else {
                $data = [];
            }  

            return [
                "status" => 1,
                "data" => $data,
                "error" => null
            ]; 

        } else {
            $dataType = strstr($param, '_', true);

            if ($dataType == 'courseId') {
                $courseId = substr(strstr($param, '_'), 1);
                // return $courseId;

                $batches = Enrollment::query()
                        ->where('student_id',auth()->user()->id)
                        ->where('course_id',$courseId)
                        ->get('batch_id')
                        ->toArray();

                // return $batches;

                foreach($batches as $val){
                    $date = ClassOccurranceDate::query()
                        ->whereRelation(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                            'classParticipants',
                            'student_id',
                            auth()->user()->id
                            )
                        )
                        ->whereRelation(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                             'classCourse',
                             'course_id',
                             $courseId
                            )
                        )
                        ->whereRelation(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                             'classCourse',
                             fn(Builder $builder) => $builder->whereRelation(
                                'classCourseBatch',
                                'batch_id',
                                $val['batch_id']
                               )
                            )
                        )
                        ->whereRelation(
                            'classes',
                            'status',
                            Classes::ONN
                        )
                        ->get('class_start as date')
                        ->toArray();
                    if($date){
                        foreach($date as $val){
                            $data[]=date('Y-m-d',strtotime($val['date']));
                        }     
                    } else {
                        $data = [];
                    }               
                }
                return [
                    "status" => 1,
                    "data" => $data,
                    "error" => null
                ];                  
            }

            if($dataType == "pkgId"){
                $pkgId = substr(strstr($param, '_'), 1);

                    $date = ClassOccurranceDate::query()
                        ->whereRelation(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                            'classParticipants',
                            'student_id',
                            auth()->user()->id
                            )
                        )
                        ->whereRelation(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                             'classPackage',
                             'package_id',
                             $pkgId
                            )
                        )
                        ->whereRelation(
                            'classes',
                            'status',
                            Classes::ONN
                        )
                        ->get('class_start as date')
                        ->toArray();
                    if($date){
                        foreach($date as $val){
                            $data[]=date('Y-m-d',strtotime($val['date']));
                        }     
                    } else {
                        $data = [];
                    }  
                return [
                    "status" => 1,
                    "data" => $data,
                    "error" => null
                ]; 
            }
        }

        
    }
}
