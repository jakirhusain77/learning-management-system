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
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassExpert;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassPackage;
use Modules\Class\Entities\ClassParticipants;
use Modules\Class\Entities\ClassTopicAndType;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\StudentClasses\Http\Resources\ClassDetailsResource;
use Modules\StudentClasses\Http\Resources\ClassStudentDetailsResource;
use Modules\StudentClasses\Http\Resources\StudentClassResource;
use Modules\StudentClasses\Repositories\Interfaces\StudentClassesRepositoryInterface;

trait StudentClassesTrait
{
    
    private StudentClassesRepositoryInterface $studentClassesRepo;

    public function __construct(StudentClassesRepositoryInterface $studentClassesRepo) {
       $this->studentClassesRepo = $studentClassesRepo;
    }

    // public function getAllClass()
    // {
    //     return ClassDetailsResource::collection($this->studentClassesRepo->getAllClass(auth()->user()->id));
    // }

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

            if($date){
                foreach($date as $val){
                    $data[]=date('Y-m-d',strtotime($val['date']));
                }  
                return [
                    "status" => 1,
                    "data" => $data,
                    "error" => null
                ];   
            } else {
                return [
                    "status" => 1,
                    "data" => [],
                    "error" => "Date Not Available"
                ];
            }  

            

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
                        return [
                            "status" => 1,
                            "data" => $data,
                            "error" => null
                        ];
                    } else {
                        return [
                            "status" => 1,
                            "data" => [],
                            "error" => "Date Not Available"
                        ]; 
                    }               
                }                 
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
                    return [
                        "status" => 1,
                        "data" => $data,
                        "error" => null
                    ];    
                } else {
                    return [
                        "status" => 1,
                        "data" => [],
                        "error" => "Date Not Available"
                    ];
                }  
            }
        }

        return [
            "status" => 1,
            "data" => [],
            "error" => "Date Not Available"
        ];
    }

    public function getAllClass($param,$date = null)
    {
        $data = $course_data = $pkg_data = $pkg_data_id = [];
        if ($date == null) {
            $date = date("Y-m-d");
        }
        if($param == 'all'){
            $fetch = Classes::query()
                        ->where(
                            'status',
                            Classes::ONN
                        )                   
                        ->whereRelation(
                            'classParticipants',
                            'student_id',
                            auth()->user()->id
                        )
                        ->whereRelation(
                            'classParticipants',
                            fn(Builder $builder) => $builder->whereBetween(
                                'classDate',
                                [$date." 00:00:00", $date." 23:59:59"]
                            )
                        )
                        ->get()
                        ->toArray();

            if($fetch){
                foreach($fetch as $key => $val){
                    $fetch[$key]['className'] = $fetch[$key]['class_name'];

                    $paricipant = ClassParticipants::query()
                            ->where('class_id',$val['id'])
                            ->first(['student_id','classDate as class_start','is_attended']);
                    $fetch[$key]['student_id'] = $paricipant['student_id'];
                    $fetch[$key]['class_start'] =$paricipant['class_start'];
                    $fetch[$key]['is_attended'] = $paricipant['is_attended'];

                    $topicType = ClassTopicAndType::query()
                            ->where('class_id',$val['id'])
                            ->get(['type','topic']);
                            $fetch[$key]['topic_type'] = '';
                    if($topicType){
                        foreach ($topicType as $yss => $top) {
                            $fetch[$key]['topic_type'] .= $top['topic'] . "(" . $top['type'] . "),";
                        }

                        $fetch[$key]['topic_type'] = substr($fetch[$key]['topic_type'], 0, -1);
                    }

                    $experts = ClassExpert::query()
                            ->where('class_id',$val['id'])
                            ->get(['expert_name','linkedin']);
                    if ($experts) {
                        foreach ($experts as $exk => $exv) {
                            $fetch[$key]['experts'][$exk]['expert_name'] = $exv['expert_name'];
                            $fetch[$key]['experts'][$exk]['linkedin'] = $exv['linkedin'];
                        }
                    }

                    $course = Course::query()
                            ->whereRelation(
                                'classCourseMapping',
                                'class_id',
                                $val['id']
                            )
                            ->get('course_name');

                    if($course){
                        foreach ($course as $keys => $vals) {
                           $course_data[] = $vals['course_name'];
                        }
                        $fetch[$key]['course_name'] = implode(',', $course_data) ;
                    }

                    $pkgs = Package::query()
                            ->whereRelation(
                                'classPackage',
                                'class_id',
                                $val['id']
                            )
                            ->get('name');

                    if($pkgs){
                        foreach ($pkgs as $keys => $vals) {
                           $pkg_data[] = $vals['name'];
                        }
                        $fetch[$key]['pkg_name'] = implode(',', $pkg_data) ;
                    }

                    $pkg_ids = ClassPackage::query()
                            ->where('class_id',$val['id'])
                            ->get('package_id');
                    if($pkg_ids){
                        foreach ($pkg_ids as $keys => $vals) {
                            $pkg_data_id[] = $vals['package_id'];
                         }
                         $fetch[$key]['pkg_ids'] = implode(',', $pkg_data_id) ;
                    }

                }
                return [
                    "status" => 1,
                    "data" => StudentClassResource::collection($fetch),
                    "error" => null
                ];
            }
            return [
                "status" => 1,
                "data" => [],
                "error" => "Data not Available"
            ]; 

        } elseif($param == 'dashboard') {
            $fetch = Classes::query()
                        ->where(
                            'status',
                            Classes::ONN
                        )                   
                        ->whereRelation(
                            'classParticipants',
                            'student_id',
                            auth()->user()->id
                        )
                        // ->whereRelation(
                        //     'classParticipants',
                        //     fn(Builder $builder) => $builder->whereBetween(
                        //         'classDate_',
                        //         [$date." 00:00:00", $date." 23:59:59"]
                        //     )
                        // )
                        ->latest()
                        ->limit(3)
                        ->get()
                        ->toArray();

            

            if($fetch){
                foreach($fetch as $key => $val){
                    $fetch[$key]['className'] = $fetch[$key]['class_name'];
                    $paricipant = ClassParticipants::query()
                            ->where('class_id',$val['id'])
                            ->first(['student_id','classDate as class_start','is_attended']);
                    $fetch[$key]['student_id'] = $paricipant['student_id'];
                    $fetch[$key]['class_start'] =$paricipant['class_start'];
                    $fetch[$key]['is_attended'] = $paricipant['is_attended'];

                    $topicType = ClassTopicAndType::query()
                            ->where('class_id',$val['id'])
                            ->get(['type','topic']);
                            $fetch[$key]['topic_type'] = '';
                    if($topicType){
                        foreach ($topicType as $yss => $top) {
                            $fetch[$key]['topic_type'] .= $top['topic'] . "(" . $top['type'] . "),";
                        }

                        $fetch[$key]['topic_type'] = substr($fetch[$key]['topic_type'], 0, -1);
                    }

                    $experts = ClassExpert::query()
                            ->where('class_id',$val['id'])
                            ->get(['expert_name','linkedin']);
                    if ($experts) {
                        foreach ($experts as $exk => $exv) {
                            $fetch[$key]['experts'][$exk]['expert_name'] = $exv['expert_name'];
                            $fetch[$key]['experts'][$exk]['linkedin'] = $exv['linkedin'];
                        }
                    }

                    $course = Course::query()
                            ->whereRelation(
                                'classCourseMapping',
                                'class_id',
                                $val['id']
                            )
                            ->get('course_name');

                    if($course){
                        foreach ($course as $keys => $vals) {
                           $course_data[] = $vals['course_name'];
                        }
                        $fetch[$key]['course_name'] = implode(',', $course_data) ;
                    }

                    $pkgs = Package::query()
                            ->whereRelation(
                                'classPackage',
                                'class_id',
                                $val['id']
                            )
                            ->get('name');

                    if($pkgs){
                        foreach ($pkgs as $keys => $vals) {
                           $pkg_data[] = $vals['name'];
                        }
                        $fetch[$key]['pkg_name'] = implode(',', $pkg_data) ;
                    }

                    $pkg_ids = ClassPackage::query()
                            ->where('class_id',$val['id'])
                            ->get('package_id');
                    if($pkg_ids){
                        foreach ($pkg_ids as $keys => $vals) {
                            $pkg_data_id[] = $vals['package_id'];
                         }
                         $fetch[$key]['pkg_ids'] = implode(',', $pkg_data_id) ;
                    }

                }

                return [
                    "status" => 1,
                    "data" => $fetch,
                    "error" => null
                ]; 
            }
            return [
                "status" => 1,
                "data" => [],
                "error" => "Data not Available"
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
                        
                foreach($batches as $val){
                    $fetch = Classes::query()
                    ->where(
                        'status',
                        Classes::ONN
                    )                   
                    ->whereRelation(
                        'classParticipants',
                        'student_id',
                        auth()->user()->id
                    )
                    ->whereRelation(
                        'classParticipants',
                        fn(Builder $builder) => $builder->whereBetween(
                            'classDate',
                            [$date." 00:00:00", $date." 23:59:59"]
                        )
                    )
                    ->whereRelation(
                         'classCourse',
                         'course_id',
                         $courseId
                    )
                    ->whereRelation(
                         'classCourse',
                         fn(Builder $builder) => $builder->whereRelation(
                            'classCourseBatch',
                            'batch_id',
                            $val['batch_id']
                           )
                    )
                    ->get()
                    ->toArray();

                    if($fetch){
                        foreach($fetch as $key => $val){
                        $fetch[$key]['className'] = $fetch[$key]['class_name'];

                            $paricipant = ClassParticipants::query()
                                    ->where('class_id',$val['id'])
                                    ->first(['student_id','classDate as class_start','is_attended']);
                            $fetch[$key]['student_id'] = $paricipant['student_id'];
                            $fetch[$key]['class_start'] =$paricipant['class_start'];
                            $fetch[$key]['is_attended'] = $paricipant['is_attended'];

                            $topicType = ClassTopicAndType::query()
                                    ->where('class_id',$val['id'])
                                    ->get(['type','topic']);
                                    $fetch[$key]['topic_type'] = '';
                            if($topicType){
                                foreach ($topicType as $yss => $top) {
                                    $fetch[$key]['topic_type'] .= $top['topic'] . "(" . $top['type'] . "),";
                                }

                                $fetch[$key]['topic_type'] = substr($fetch[$key]['topic_type'], 0, -1);
                            }

                            $experts = ClassExpert::query()
                                    ->where('class_id',$val['id'])
                                    ->get(['expert_name','linkedin']);
                            if ($experts) {
                                foreach ($experts as $exk => $exv) {
                                    $fetch[$key]['experts'][$exk]['expert_name'] = $exv['expert_name'];
                                    $fetch[$key]['experts'][$exk]['linkedin'] = $exv['linkedin'];
                                }
                            }

                            $course = Course::query()
                                    ->whereRelation(
                                        'classCourseMapping',
                                        'class_id',
                                        $val['id']
                                    )
                                    ->get('course_name');

                            if($course){
                                foreach ($course as $keys => $vals) {
                                $course_data[] = $vals['course_name'];
                                }
                                $fetch[$key]['course_name'] = implode(',', $course_data) ;
                            }

                            $pkgs = Package::query()
                                    ->whereRelation(
                                        'classPackage',
                                        'class_id',
                                        $val['id']
                                    )
                                    ->get('name');

                            if($pkgs){
                                foreach ($pkgs as $keys => $vals) {
                                $pkg_data[] = $vals['name'];
                                }
                                $fetch[$key]['pkg_name'] = implode(',', $pkg_data) ;
                            }

                            $pkg_ids = ClassPackage::query()
                                    ->where('class_id',$val['id'])
                                    ->get('package_id');
                            if($pkg_ids){
                                foreach ($pkg_ids as $keys => $vals) {
                                    $pkg_data_id[] = $vals['package_id'];
                                }
                                $fetch[$key]['pkg_ids'] = implode(',', $pkg_data_id) ;
                            }

                        }
                    }
                }
                if($fetch){
                    return [
                        "status" => 1,
                        "data" => $fetch,
                        "error" => null
                    ]; 
                } else {
                    return [
                        "status" => 1,
                        "data" => [],
                        "error" => "Data not Available"
                    ];
                }
            }

            if($dataType == "pkgId"){
                $pkgId = substr(strstr($param, '_'), 1);
                $fetch = Classes::query()
                ->where(
                    'status',
                    Classes::ONN
                )                   
                ->whereRelation(
                    'classParticipants',
                    'student_id',
                    auth()->user()->id
                )
                ->whereRelation(
                    'classParticipants',
                    fn(Builder $builder) => $builder->whereBetween(
                        'classDate',
                        [$date." 00:00:00", $date." 23:59:59"]
                    )
                )
                ->whereRelation(
                     'classPackage',
                     'package_id',
                     $pkgId
                )
                ->get()
                ->toArray();

                if($fetch){
                    foreach($fetch as $key => $val){
                        $fetch[$key]['className'] = $fetch[$key]['class_name'];
                        $paricipant = ClassParticipants::query()
                                ->where('class_id',$val['id'])
                                ->first(['student_id','classDate as class_start','is_attended']);
                        $fetch[$key]['student_id'] = $paricipant['student_id'];
                        $fetch[$key]['class_start'] =$paricipant['class_start'];
                        $fetch[$key]['is_attended'] = $paricipant['is_attended'];

                        $topicType = ClassTopicAndType::query()
                                ->where('class_id',$val['id'])
                                ->get(['type','topic']);
                                $fetch[$key]['topic_type'] = '';
                        if($topicType){
                            foreach ($topicType as $yss => $top) {
                                $fetch[$key]['topic_type'] .= $top['topic'] . "(" . $top['type'] . "),";
                            }

                            $fetch[$key]['topic_type'] = substr($fetch[$key]['topic_type'], 0, -1);
                        }

                        $experts = ClassExpert::query()
                                ->where('class_id',$val['id'])
                                ->get(['expert_name','linkedin']);
                        if ($experts) {
                            foreach ($experts as $exk => $exv) {
                                $fetch[$key]['experts'][$exk]['expert_name'] = $exv['expert_name'];
                                $fetch[$key]['experts'][$exk]['linkedin'] = $exv['linkedin'];
                            }
                        }

                        $course = Course::query()
                                ->whereRelation(
                                    'classCourseMapping',
                                    'class_id',
                                    $val['id']
                                )
                                ->get('course_name');

                        if($course){
                            foreach ($course as $keys => $vals) {
                            $course_data[] = $vals['course_name'];
                            }
                            $fetch[$key]['course_name'] = implode(',', $course_data) ;
                        }

                        $pkgs = Package::query()
                                ->whereRelation(
                                    'classPackage',
                                    'class_id',
                                    $val['id']
                                )
                                ->get('name');

                        if($pkgs){
                            foreach ($pkgs as $keys => $vals) {
                            $pkg_data[] = $vals['name'];
                            }
                            $fetch[$key]['pkg_name'] = implode(',', $pkg_data) ;
                        }

                        $pkg_ids = ClassPackage::query()
                                ->where('class_id',$val['id'])
                                ->get('package_id');
                        if($pkg_ids){
                            foreach ($pkg_ids as $keys => $vals) {
                                $pkg_data_id[] = $vals['package_id'];
                            }
                            $fetch[$key]['pkg_ids'] = implode(',', $pkg_data_id) ;
                        }

                    }
                    return [
                        "status" => 1,
                        "data" => $fetch,
                        "error" => null
                    ]; 
                }                
                return [
                    "status" => 1,
                    "data" => [],
                    "error" => "Data not Available"
                ];
                    
            }
        }
        return [
            "status" => 1,
            "data" => [],
            "error" => "Data not Available"
        ]; 
        
    }
}
