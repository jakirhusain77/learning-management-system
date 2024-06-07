<?php

namespace Modules\NPS\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Enrollment\Entities\Enrollment;

class InsertNPSReportData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $studentId;

    public function __construct($studentId)
    {
        $this->studentId = $studentId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        
        $enrollments = Enrollment::where('student_id', $this->studentId)
                      ->where('status', Enrollment::ACTIVE)
                      ->select('bootcamp_id', 'package_id','course_id')
                      ->groupBy('bootcamp_id', 'package_id','course_id')
                      ->get();

        Log::info("Enrollments Count: " . $enrollments);

        $couseExist = 0;
        $bootcampExist = 0;
        $packageExist = 0;
        foreach ($enrollments as $enrollment) {
            if($enrollment->bootcamp_id != null){
                $this->addDataInBootcampReportTable();

            } elseif($enrollment->package_id != null){
                $packageExist = 1;
            } else{
                $couseExist = 1;
            }
        }
    }


    public function addDataInBootcampReportTable()
    {
        Log::info('method challla jakir');
        DB::statement("TRUNCATE TABLE `nps_test_table`");
        DB::statement("
            INSERT INTO `nps_test_table` (`id`,`bootcamp_id`, `bootcamp_name`, `promoters`, `detractors`, `total_responses`, `total_students`, `nps`)
            SELECT
                ROW_NUMBER() OVER (ORDER BY IFNULL(
                    (
                        (SUM(CASE WHEN n.rating > 8 THEN 1 ELSE 0 END) - SUM(CASE WHEN n.rating < 7 THEN 1 ELSE 0 END))
                        / NULLIF(COUNT(n.id), 0) * 100
                    ), 0
                ) ASC, b.id) AS id,
                b.id AS bootcamp_id,
                b.name AS bootcamp_name,
                SUM(CASE WHEN n.rating > 8 THEN 1 ELSE 0 END) AS promoters,
                SUM(CASE WHEN n.rating < 7 THEN 1 ELSE 0 END) AS detractors,
                COUNT(n.id) AS total_responses,
                COUNT(DISTINCT n.student_id) AS total_students,
                IFNULL(
                    (
                        (SUM(CASE WHEN n.rating > 8 THEN 1 ELSE 0 END) - SUM(CASE WHEN n.rating < 7 THEN 1 ELSE 0 END))
                        / NULLIF(COUNT(n.id), 0) * 100
                    ), 0
                ) AS nps
            FROM
                bootcamps AS b
            LEFT JOIN (
                SELECT
                    e.id,
                    e.student_id,
                    e.bootcamp_id
                FROM
                    enrollments e
                INNER JOIN (
                    SELECT
                        student_id,
                        bootcamp_id,
                        MIN(id) AS min_id
                    FROM
                        enrollments
                    GROUP BY
                        student_id, bootcamp_id
                ) ue ON e.id = ue.min_id
            ) ue ON b.id = ue.bootcamp_id
            LEFT JOIN
                students AS s ON ue.student_id = s.id
            LEFT JOIN
                nps_form_v2 AS n ON n.student_id = s.id
            WHERE
                b.id > 2
            GROUP BY
                b.id
        ");
    }


    public function addDataInPackageReportTable()
    {
        
    }

    public function addDataInCourseReportTable()
    {
        
    }
    
}
