<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Enrollment\Entities\EnrollmentCSVReport;

class EnrollmentCSVReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        EnrollmentCSVReport::factory()
            ->count(4)
            ->create()
            ->each(function(EnrollmentCSVReport $EnrollmentCSVReport){
                $url = 'https://www.stats.govt.nz/assets/Uploads/Household-expenditure-statistics/Household-expenditure-statistics-Year-ended-June-2019/Download-data/detailed-household-expenditure-year-ended-June-2019-csv.csv';
                $EnrollmentCSVReport
                    ->addMediaFromUrl($url)
                    ->toMediaCollection('enrollment_csv_report');
            });
    }
}
