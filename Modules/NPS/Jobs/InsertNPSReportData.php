<?php

namespace Modules\NPS\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSBootcampData;
use Modules\NPS\Entities\NPSCourseData;
use Modules\NPS\Entities\NPSFormV2;
use Modules\NPS\Entities\NPSPackageData;
use Modules\Package\Entities\Package;

class InsertNPSReportData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const ENROLLMENT_AS = 'enrollments as e';
    private const NPS_V2_AS = 'nps_form_v2 as n';
    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $studentId;
    protected $nps;

    public function __construct($studentId, $nps)
    {
        $this->studentId = $studentId;
        $this->nps = $nps;
    }

     /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $enrollmentTypes = [
            Enrollment::BOOTCAMP_ENROLLMENT => ['field' => 'bootcamp_id', 'method' => 'updateDataInBootcampReportTable'],
            Enrollment::PACKAGE_ENROLLMENT => ['field' => 'package_id', 'method' => 'addDataInPackageReportTable'],
            Enrollment::NORMAL_ENROLLMENT => ['field' => 'course_id', 'method' => 'addDataInCourseReportTable']
        ];
        
        foreach ($enrollmentTypes as $type => $info) {
            $enrollments = Enrollment::where('student_id', $this->studentId)
                // ->where('status', Enrollment::ACTIVE)
                ->where('type', $type)
                ->select($info['field'])
                ->groupBy($info['field'])
                ->get();
            
            if (!$enrollments->isEmpty()) {
                foreach ($enrollments as $enrollment) {
                    $this->{$info['method']}($enrollment->{$info['field']});
                }
            }
        }
    }


    public function updateDataInBootcampReportTable($bootcampId)
    {
        try {
            $bootcamp = DB::table('nps_bootcamp_data')->where('bootcamp_id', $bootcampId)->first();

            if ($bootcamp) {
                if ($this->nps->rating > 8) {
                    $bootcamp->promoters += 1;
                } elseif($this->nps->rating < 7) {
                    $bootcamp->detractors += 1;
                }
                $bootcamp->total_responses += 1;

                // Calculate NPS score
                $bootcamp->nps = ($bootcamp->promoters - $bootcamp->detractors) / ($bootcamp->total_responses) * 100;

                // Calculate promoter and detractor percentages
                $promoterPer = $bootcamp->total_responses
                    ? number_format(($bootcamp->promoters / $bootcamp->total_responses) * 100, 2)
                    : 0;
                $detractorPer = $bootcamp->total_responses
                    ? number_format(($bootcamp->detractors / $bootcamp->total_responses) * 100, 2)
                    : 0;

                $nps = $promoterPer - $detractorPer;


                // Calculate total unique students
                $totalStudents = DB::table('bootcamps as b')
                    ->leftJoin(self::ENROLLMENT_AS, 'e.bootcamp_id', '=', 'b.id')
                    ->leftJoin(self::NPS_V2_AS, 'n.student_id', '=', 'e.student_id')
                    ->where('b.id', $bootcampId)
                    ->distinct('n.student_id')
                    ->count('n.student_id');

                $bootcamp->total_students = $totalStudents;

                // Update the bootcamp data
                DB::table('nps_bootcamp_data')
                    ->where('bootcamp_id', $bootcampId)
                    ->update([
                        'promoters' => $bootcamp->promoters,
                        'detractors' => $bootcamp->detractors,
                        'total_responses' => $bootcamp->total_responses,
                        'total_students' => $bootcamp->total_students,
                        'nps' => $nps,
                    ]);
            } else{
                $promoter = 0;
                $detractor = 0;
                $totResp = 0;
                $bootcampName = Bootcamp::where('id',$bootcampId)->pluck('name');
                $npsForms = NPSFormV2::where('student_id',$this->studentId)->get();

                if($npsForms){
                    foreach($npsForms as $val){
                        if($val['rating'] > 8){
                            $promoter += 1;
                        } elseif($val['rating'] < 7) {
                            $detractor += 1;
                        }
                        $totResp += 1;
                    }

                    // Calculate promoter and detractor percentages
                    $promoterPer =  $totResp
                        ? number_format(($promoter /  $totResp) * 100, 2)
                        : 0;
                    $detractorPer =  $totResp
                        ? number_format(($detractor /  $totResp) * 100, 2)
                        : 0;

                    $nps = $promoterPer - $detractorPer;

                    NPSBootcampData::create([
                        'bootcamp_id' => $bootcampId,
                        'bootcamp_name' => $bootcampName[0],
                        'promoters' => $promoter,
                        'detractors' => $detractor,
                        'total_responses' => $totResp,
                        'total_students' => 1,
                        'nps' => $nps
                    ]);
 

                } else {
                    if($this->nps->rating > 8){
                        $nps = 100;
                    } elseif($this->nps->rating < 7) {
                        $nps = -100;
                    } else {
                        $nps = 0;
                    }

                    NPSBootcampData::create([
                        'bootcamp_id' => $bootcampId,
                        'bootcamp_name' => $bootcampName[0],
                        'promoters' => $this->nps->rating > 8 ? 1 : 0,
                        'detractors' => $this->nps->rating < 7 ? 1 : 0,
                        'total_responses' => 1,
                        'total_students' => 1,
                        'nps' => $nps
                    ]);

                }
            }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
        }
    }

    public function addDataInPackageReportTable($packageId)
    {
        try {
            $package = DB::table('nps_package_data')->where('package_id', $packageId)->first();

            if ($package) {
                if ($this->nps->rating > 8) {
                    $package->promoters += 1;
                } elseif($this->nps->rating < 7) {
                    $package->detractors += 1;
                }
                $package->total_responses += 1;

                // Calculate NPS score
                $package->nps = ($package->promoters - $package->detractors) / ($package->total_responses) * 100;

                // Calculate promoter and detractor percentages
                $promoterPer = $package->total_responses
                    ? number_format(($package->promoters / $package->total_responses) * 100, 2)
                    : 0;
                $detractorPer = $package->total_responses
                    ? number_format(($package->detractors / $package->total_responses) * 100, 2)
                    : 0;

                $nps = $promoterPer - $detractorPer;

                Log::info("nps: " . $nps);

                // Calculate total unique students
                $totalStudents = DB::table('packages as p')
                    ->leftJoin(self::ENROLLMENT_AS, 'e.package_id', '=', 'p.id')
                    ->leftJoin(self::NPS_V2_AS, 'n.student_id', '=', 'e.student_id')
                    ->where('p.id', $packageId)
                    ->distinct('n.student_id')
                    ->count('n.student_id');

                $package->total_students = $totalStudents;

                // Update the Package data
                DB::table('nps_package_data')
                    ->where('package_id', $packageId)
                    ->update([
                        'promoters' => $package->promoters,
                        'detractors' => $package->detractors,
                        'total_responses' => $package->total_responses,
                        'total_students' => $package->total_students,
                        'nps' => $nps,
                    ]);
                } else {
                    $promoter = 0;
                    $detractor = 0;
                    $totResp = 0;
                    $packageName = Package::where('id',$packageId)->pluck('name');
                    $npsForms = NPSFormV2::where('student_id',$this->studentId)->get();
    
                    if($npsForms){
                        foreach($npsForms as $val){
                            if($val['rating'] > 8){
                                $promoter += 1;
                            } elseif($val['rating'] < 7) {
                                $detractor += 1;
                            }
                            $totResp += 1;
                        }
    
                        // Calculate promoter and detractor percentages
                        $promoterPer =  $totResp
                            ? number_format(($promoter /  $totResp) * 100, 2)
                            : 0;
                        $detractorPer =  $totResp
                            ? number_format(($detractor /  $totResp) * 100, 2)
                            : 0;
    
                        $nps = $promoterPer - $detractorPer;
    
                        NPSPackageData::create([
                            'package_id' => $packageId,
                            'package_name' => $packageName[0],
                            'promoters' => $promoter,
                            'detractors' => $detractor,
                            'total_responses' => $totResp,
                            'total_students' => 1,
                            'nps' => $nps
                        ]);
    
    
                    } else {
                        if($this->nps->rating > 8){
                            $nps = 100;
                        } elseif($this->nps->rating < 7) {
                            $nps = -100;
                        } else {
                            $nps = 0;
                        }
    
                        NPSPackageData::create([
                            'package_id' => $packageId,
                            'package_name' => $packageName[0],
                            'promoters' => $this->nps->rating > 8 ? 1 : 0,
                            'detractors' => $this->nps->rating < 7 ? 1 : 0,
                            'total_responses' => 1,
                            'total_students' => 1,
                            'nps' => $nps
                        ]);
                    }
                }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
        }
    }

    public function addDataInCourseReportTable($courseId)
    {
        try {
            $course = DB::table('nps_course_data')->where('course_id', $courseId)->first();

            if ($course) {
                if ($this->nps->rating > 8) {
                    $course->promoters += 1;
                } elseif($this->nps->rating < 7) {
                    $course->detractors += 1;
                }
                $course->total_responses += 1;

                // Calculate NPS score
                $course->nps = ($course->promoters - $course->detractors) / ($course->total_responses) * 100;

                // Calculate promoter and detractor percentages
                $promoterPer = $course->total_responses
                    ? number_format(($course->promoters / $course->total_responses) * 100, 2)
                    : 0;
                $detractorPer = $course->total_responses
                    ? number_format(($course->detractors / $course->total_responses) * 100, 2)
                    : 0;

                $nps = $promoterPer - $detractorPer;

                Log::info("nps: " . $nps);

                // Calculate total unique students
                $totalStudents = DB::table('courses as b')
                    ->leftJoin(self::ENROLLMENT_AS, 'e.course_id', '=', 'b.id')
                    ->leftJoin(self::NPS_V2_AS, 'n.student_id', '=', 'e.student_id')
                    ->where('b.id', $courseId)
                    ->where('e.type', Enrollment::NORMAL_ENROLLMENT)
                    ->distinct('n.student_id')
                    ->count('n.student_id');

                $course->total_students = $totalStudents;

                // Update the course data
                DB::table('nps_course_data')
                    ->where('course_id', $courseId)
                    ->update([
                        'promoters' => $course->promoters,
                        'detractors' => $course->detractors,
                        'total_responses' => $course->total_responses,
                        'total_students' => $course->total_students,
                        'nps' => $nps,
                    ]);
            } else {
                    $promoter = 0;
                    $detractor = 0;
                    $totResp = 0;
                    $courseName = Course::where('id',$courseId)->pluck('course_name');
                    $npsForms = NPSFormV2::where('student_id',$this->studentId)->get();
    
                    if($npsForms){
                        foreach($npsForms as $val){
                            if($val['rating'] > 8){
                                $promoter += 1;
                            } elseif($val['rating'] < 7) {
                                $detractor += 1;
                            }
                            $totResp += 1;
                        }
    
                        // Calculate promoter and detractor percentages
                        $promoterPer =  $totResp
                            ? number_format(($promoter /  $totResp) * 100, 2)
                            : 0;
                        $detractorPer =  $totResp
                            ? number_format(($detractor /  $totResp) * 100, 2)
                            : 0;
    
                        $nps = $promoterPer - $detractorPer;
    
                        NPSCourseData::create([
                            'course_id' => $courseId,
                            'course_name' => $courseName[0],
                            'promoters' => $promoter,
                            'detractors' => $detractor,
                            'total_responses' => $totResp,
                            'total_students' => 1,
                            'nps' => $nps
                        ]);
    
    
                    } else {
                        if($this->nps->rating > 8){
                            $nps = 100;
                        } elseif($this->nps->rating < 7) {
                            $nps = -100;
                        } else {
                            $nps = 0;
                        }
    
                        NPSCourseData::create([
                            'course_id' => $courseId,
                            'course_name' => $courseName[0],
                            'promoters' => $this->nps->rating > 8 ? 1 : 0,
                            'detractors' => $this->nps->rating < 7 ? 1 : 0,
                            'total_responses' => 1,
                            'total_students' => 1,
                            'nps' => $nps
                        ]);
                    }
                }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
        }
    }
    
}
