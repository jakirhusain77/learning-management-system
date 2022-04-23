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
        $this->call([
            RolesAndPermissionsSeeder::class,
            CountrySeeder::class,

            ClassSeeder::class,
            ClassExpertSeeder::class,
            ClassHostSeeder::class,
            ClassPackageSeeder::class,
            ClassTopicAndTypeSeeder::class,
            ClassParticipantsSeeder::class,
            ClassOccurranceDateSeeder::class,
            ClassCourseBatchSeeder::class,
            ClassCourseMappingSeeder::class,
            EnrollmentQuestionSeeder::class,
            AssignmentCSATFormReasonsSeeder::class,
            UserSeeder::class,
            JobRoleSeeder::class,
            CourseBatchSeeder::class,
            CourseCategorySeeder::class,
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
        ]);
    }
}
