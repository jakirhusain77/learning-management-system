<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        set_time_limit(300);
        $this->call([
            RolesAndPermissionsSeeder::class,
            CountrySeeder::class,
            ClassSeeder::class,
            CourseCategorySeeder::class,
            EnrollmentQuestionSeeder::class,
            AssignmentCSATFormReasonsSeeder::class,
            UserSeeder::class,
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
            StateSeeder::class,
            EvaluatorCSATFormSeeder::class,
            EvaluatorCSATFormReasonSeeder::class,
            EvaluatorCSATFormReasonMapingSeeder::class,
            AssignmentLogSeeder::class,
            NotificationTagsSeeder::class,
            NotificationCategorySeeder::class,
            NotificationSeeder::class,
            BatchNotificationSeeder::class,
            NotificationChannelSeeder::class,
            ChannelNotificationSeeder::class,
            CourseNotificationSeeder::class,
            PackageNotificationSeeder::class,
            NotificationTagSeeder::class,
            NotificationUserSeeder::class,
            CourseFeaturedAssignmentMappingSeeder::class,
            NotificationCommentSeeder::class,
            EnrollmentCSVReportSeeder::class,
            ProjectCategorySeeder::class,
            ProjectSeeder::class,
            StudentAssignmentVideoMappingSeeder::class
        ]);
    }
}
