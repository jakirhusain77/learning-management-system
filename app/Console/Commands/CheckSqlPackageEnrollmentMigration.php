<?php

namespace App\Console\Commands;

use File;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Enrollment\Entities\Enrollment;
use function PHPUnit\Framework\assertDirectoryDoesNotExist;

class CheckSqlPackageEnrollmentMigration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'check:package-enrollments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $rows = $this->ask('How many students you want to check?', 15);
        $this->check($rows);
        return 0;
    }

    private function check(int $rows): void
    {
        if (!File::exists(public_path() . '/files')) {
            File::makeDirectory(public_path() . '/files');
        }

        //creating the enrollment file
        $filename = public_path('files/enrollments.csv');
        $enrollmentCsvFile = fopen($filename, 'wb');

        //creating the studentAssignments file
        $filename = public_path('files/studentAssignments.csv');
        $studentAssignmentsCsvFile = fopen($filename, 'wb');

        fputcsv($enrollmentCsvFile, [
            'Student Id',
            'Enrollment Count With Command',
            'Enrollment Count With Sql',
            'Matched'
        ]);

        fputcsv($studentAssignmentsCsvFile, [
            'Enrollment Id',
            'Student Assignments Count With Command',
            'Student Assignments Count With Sql',
            'Matched',
            'Course Matched'
        ]);

        $students = Enrollment::query()
            ->select(['student_id', 'package_id'])
            ->whereNotNull('package_id')
            ->groupBy('student_id')
            ->limit($rows)
            ->inRandomOrder()
            ->get();

        foreach ($students as $data) {
            $packageEnrollments = Enrollment::query()
                ->withCount('studentAssignments')
                ->whereNotNull('package_id')
                ->where('student_id', $data->student_id)
                ->get();

            $studentPackageEnrollmentsWithSqlMigration = collect(
                DB::connection('sql_migration')
                    ->select("select `enrollments`.*, (select count(*) from `student_assignments` where `enrollments`.`id` = `student_assignments`.`enrollment_id`) as `student_assignments_count`
                from `enrollments`
                where `package_id` is not null and `student_id` = {$data->student_id}")
            );

            foreach ($packageEnrollments as $enrollment) {
                fputcsv($studentAssignmentsCsvFile, [
                    $data->student_id,
                    $enrollment->student_assignments_count,
                    $studentPackageEnrollmentsWithSqlMigration
                        ->where('id', $enrollment->id)
                        ->first()->student_assignments_count,
                    $enrollment->student_assignments_count ===
                    $studentPackageEnrollmentsWithSqlMigration
                        ->where('id', $enrollment->id)
                        ->first()->student_assignments_count
                        ? 'Yes'
                        : 'No',
                    $enrollment->course_id ===
                    $studentPackageEnrollmentsWithSqlMigration
                        ->where('id', $enrollment->id)
                        ->first()->course_id
                        ? 'Yes'
                        : 'No'
                ]);
            }

            fputcsv($enrollmentCsvFile, [
                $data->student_id,
                $packageEnrollments->count(),
                $studentPackageEnrollmentsWithSqlMigration->count(),
                $packageEnrollments->count() ===
                $studentPackageEnrollmentsWithSqlMigration->count()
                    ? 'Yes'
                    : 'No'
            ]);
        }
    }
}
