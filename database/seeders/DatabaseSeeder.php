<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\BookMaster\Database\Seeders\BookMasterDatabaseSeeder;
use Modules\Bootcamp\Database\Seeders\BootcampDatabaseSeeder;
use Modules\PerformanceCoach\Database\Seeders\PerformanceCoachDatabaseSeeder;
use Modules\PerformanceCoach\Database\Seeders\PerformanceCoachRangeTableSeeder;
use Modules\PerformanceCoach\Database\Seeders\PerformanceCoachSlotTableSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            BookMasterDatabaseSeeder::class,
            CountrySeeder::class,
            WeekdaySeeder::class,
            UserSeeder::class,
            StateSeeder::class,
            ClassSeeder::class,
            CourseCategorySeeder::class,
            EnrollmentQuestionSeeder::class,
            AssignmentCSATFormReasonsSeeder::class,
            JobRoleSeeder::class,
            CourseBatchSeeder::class,
            CourseSeeder::class,
            CourseCriteriaSeeder::class,
            CourseCategoryCriteriaSeeder::class,
            CourseFaqSeeder::class,
            TopicSeeder::class,
            PackageSeeder::class,
            TagSeeder::class,
            AssignmentSeeder::class,
            CoursePlanTypeSeeder::class,
            StudentSeeder::class,
            BootcampDatabaseSeeder::class,
            EnrollmentSeeder::class,
            StudentAssignmentSeeder::class,
            ResultSeeder::class,
            NPSFormSeeder::class,
            NPSFormReasonSeeder::class,
            NPSFormReasonMapingSeeder::class,
            ClassCSATFormSeeder::class,
            ClassCSATFormReasonSeeder::class,
            ClassCSATFormReasonMapingSeeder::class,
            AssignmentCSATFormSeeder::class,
            AssignmentCSATFormReasonsMappingSeeder::class,
            EvaluatorCSATFormSeeder::class,
            EvaluatorCSATFormReasonSeeder::class,
            EvaluatorCSATFormReasonMapingSeeder::class,
            AssignmentLogSeeder::class,
            NotificationTagsSeeder::class,
            NotificationCategorySeeder::class,
            NotificationChannelSeeder::class,
            NotificationSeeder::class,
            BatchNotificationSeeder::class,
            ChannelNotificationSeeder::class,
            CourseNotificationSeeder::class,
            PackageNotificationSeeder::class,
            NotificationTagSeeder::class,
            NotificationUserSeeder::class,
            CourseFeaturedAssignmentMappingSeeder::class,
            NotificationCommentSeeder::class,
            //            EnrollmentCSVReportSeeder::class,
            ProjectCategorySeeder::class,
            ProjectSeeder::class,
            StudentAssignmentVideoMappingSeeder::class,
            PerformanceCoachDatabaseSeeder::class,
            PerformanceCoachCSATFormReasonSeeder::class,
            PerformanceCoachSlotTableSeeder::class,
            PerformanceCoachRangeTableSeeder::class,
            StudentDashboardJourneyStepSeeder::class,
            StudentDashboardJourneyStepsMappingSeeder::class,
            StudentDashboardJourneyCommentSeeder::class,

        ]);
    }
}
