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
         $enrollments = Enrollment::where('student_id', $this->studentId)
                      ->where('status', Enrollment::ACTIVE)
                      ->select('bootcamp_id', 'package_id','course_id')
                      ->groupBy('bootcamp_id', 'package_id','course_id')
                      ->get();

        $bootcamp = 0;
        $pacakge = 0;
        $course = 0;

        foreach ($enrollments as $enrollment) {
            if($enrollment->bootcamp_id != null){
                $this->updateDataInBootcampReportTable($enrollment->bootcamp_id);
                // $bootcamp = $bootcamp + 1;
            } elseif($enrollment->package_id != null){
                $this->addDataInPackageReportTable($enrollment->package_id);
                $pacakge = $pacakge + 1;
            } else{
                $this->addDataInCourseReportTable($enrollment->course_id);
                 $course = $course + 1;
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
                } else {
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

                Log::info("nps: " . $nps);

                // Calculate total unique students
                $totalStudents = DB::table('bootcamps as b')
                    ->leftJoin('enrollments as e', 'e.bootcamp_id', '=', 'b.id')
                    ->leftJoin('nps_form_v2 as n', 'n.student_id', '=', 'e.student_id')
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
            }
        } catch (\Exception $e) {
            Log::info($e->getMessage());
        }
    }




        

        // Log::info("Bootcamp chala");
        // DB::statement("TRUNCATE TABLE `nps_bootcamp_data`");

        // DB::statement("
        //     INSERT INTO `nps_bootcamp_data` (`id`,`bootcamp_id`, `bootcamp_name`, `promoters`, `detractors`, `total_responses`, `total_students`, `nps`)
        //     SELECT
        //         b.id AS bootcamp_id,
        //         COUNT(DISTINCT n.student_id) AS total_students,
        //     FROM
        //         bootcamps AS b
        //     LEFT JOIN (
        //         SELECT
        //             e.id,
        //             e.student_id,
        //             e.bootcamp_id
        //         FROM
        //             enrollments e
        //         INNER JOIN (
        //             SELECT
        //                 student_id,
        //                 bootcamp_id,
        //                 MIN(id) AS min_id
        //             FROM
        //                 enrollments
        //             GROUP BY
        //                 student_id, bootcamp_id
        //         ) ue ON e.id = ue.min_id
        //     ) ue ON b.id = ue.bootcamp_id
        //     LEFT JOIN
        //         students AS s ON ue.student_id = s.id
        //     LEFT JOIN
        //         nps_form_v2 AS n ON n.student_id = s.id
        //     WHERE
        //         b.id > 2
        //     GROUP BY
        //         b.id
        // ");
    // }


    public function addDataInPackageReportTable()
    {
        // Log::info("Package chala");

        // DB::statement("TRUNCATE TABLE `nps_package_data`");

        // DB::statement("
        //     INSERT INTO `nps_package_data` (`id`,`package_id`, `package_name`, `promoters`, `detractors`, `total_responses`, `total_students`, `nps`)
        //     SELECT
        //         ROW_NUMBER() OVER (ORDER BY IFNULL(
        //             (
        //                 (SUM(CASE WHEN n.rating > 8 THEN 1 ELSE 0 END) - SUM(CASE WHEN n.rating < 7 THEN 1 ELSE 0 END))
        //                 / NULLIF(COUNT(n.id), 0) * 100
        //             ), 0
        //         ) ASC, p.id) AS id,
        //         p.id AS package_id,
        //         p.name AS package_name,
        //         SUM(CASE WHEN n.rating > 8 THEN 1 ELSE 0 END) AS promoters,
        //         SUM(CASE WHEN n.rating < 7 THEN 1 ELSE 0 END) AS detractors,
        //         COUNT(n.id) AS total_responses,
        //         COUNT(DISTINCT n.student_id) AS total_students,
        //         IFNULL(
        //             (
        //                 (SUM(CASE WHEN n.rating > 8 THEN 1 ELSE 0 END) - SUM(CASE WHEN n.rating < 7 THEN 1 ELSE 0 END))
        //                 / NULLIF(COUNT(n.id), 0) * 100
        //             ), 0
        //         ) AS nps
        //     FROM
        //         packages AS p
        //     LEFT JOIN (
        //         SELECT
        //             e.id,
        //             e.student_id,
        //             e.package_id
        //         FROM
        //             enrollments e
        //         INNER JOIN (
        //             SELECT
        //                 student_id,
        //                 package_id,
        //                 MIN(id) AS min_id
        //             FROM
        //                 enrollments
        //             WHERE
        //                 package_id IS NOT NULL
        //             GROUP BY
        //                 student_id, package_id
        //         ) ue ON e.id = ue.min_id
        //     ) e ON p.id = e.package_id
        //     LEFT JOIN
        //         students AS s ON e.student_id = s.id
        //     LEFT JOIN
        //         nps_form_v2 AS n ON n.student_id = s.id
        //     GROUP BY
        //         p.id"
        // );
        
    }

    public function addDataInCourseReportTable()
    {
        // Log::info("Course chala");

        DB::statement("TRUNCATE TABLE `nps_course_data`");

        DB::statement("
        INSERT INTO `nps_course_data` (`id`,`course_id`, `course_name`, `promoters`, `detractors`, `total_responses`, `total_students`, `nps`)
        SELECT
                ROW_NUMBER() OVER (ORDER BY IFNULL(
                    (
                        (SUM(CASE WHEN n.rating > 8 THEN 1 ELSE 0 END) - SUM(CASE WHEN n.rating < 7 THEN 1 ELSE 0 END))
                        / NULLIF(COUNT(n.id), 0) * 100
                    ), 0
                ) ASC, c.id) AS id,
                c.id AS course_id,
                c.course_name AS course_name,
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
                courses AS c
            LEFT JOIN (
                SELECT
                    e.id,
                    e.student_id,
                    e.course_id
                FROM
                    enrollments e
                INNER JOIN (
                    SELECT
                        student_id,
                        course_id,
                        MIN(id) AS min_id
                    FROM
                        enrollments
                    WHERE
                        bootcamp_id IS NULL
                    AND
                        package_id IS NULL
                    AND
                    course_id is NOT NULL
                    GROUP BY
                        student_id, course_id
                ) ue ON e.id = ue.min_id
            ) en ON c.id = en.course_id
            LEFT JOIN
                students AS s ON en.student_id = s.id
            LEFT JOIN
                nps_form_v2 AS n ON n.student_id = s.id
            WHERE
                c.id > 2
            GROUP BY
                c.id");

        
    }
    
}
