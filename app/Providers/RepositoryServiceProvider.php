<?php

namespace App\Providers;

use App\Repositories\Interfaces\BaseRepositoryInterface;
use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Support\ServiceProvider;
use Modules\Assignment\Repositories\Classes\AssignmentRepository;
use Modules\Assignment\Repositories\Interfaces\AssignmentRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Classes\AssignmentCSATFormReasonsMappingRepository;
use Modules\AssignmentCSAT\Repositories\Classes\AssignmentCSATFormReasonsRepository;
use Modules\AssignmentCSAT\Repositories\Classes\AssignmentCSATFormRepository;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsMappingRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormRepositoryInterface;
use Modules\AssignmentSendingLog\Repositories\Classes\AssignmentLogMappingRepository;
use Modules\AssignmentSendingLog\Repositories\Classes\AssignmentLogRepository;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogMappingRepositoryInterface;
use Modules\AssignmentSendingLog\Repositories\Interfaces\AssignmentLogRepositoryInterface;
use Modules\AssignmentTag\Repositories\Classes\TagRepository;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\BookDeliveryLog\Repositories\Classes\BookDeliveryLogRepository;
use Modules\BookDeliveryLog\Repositories\Interfaces\BookDeliveryLogRepositoryInterface;
use Modules\BookMaster\Repositories\Classes\BookCourseMappingRepository;
use Modules\BookMaster\Repositories\Classes\BookMasterRepository;
use Modules\BookMaster\Repositories\Interfaces\BookCourseMappingRepositoryInterface;
use Modules\BookMaster\Repositories\Interfaces\BookMasterRepositoryInterface;
use Modules\Bootcamp\Repositories\Classes\BootcampRepository;
use Modules\Bootcamp\Repositories\Interfaces\BootcampRepositoryInterface;
use Modules\Class\Repositories\Classes\ClassRepository;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;
use Modules\ClassCSAT\Repositories\Classes\ClassCSATFormReasonMapingRepository;
use Modules\ClassCSAT\Repositories\Classes\ClassCSATFormReasonRepository;
use Modules\ClassCSAT\Repositories\Classes\ClassCSATFormRepository;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormReasonMapingRepositoryInterface;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormReasonRepositoryInterface;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormRepositoryInterface;
use Modules\Country\Repositories\Classes\CountryRepository;
use Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;
use Modules\Course\Repositories\Classes\CourseEvaluatorMappingRepository;
use Modules\Course\Repositories\Classes\CourseInstructorMappingRepository;
use Modules\Course\Repositories\Classes\CourseMentorMappingRepository;
use Modules\Course\Repositories\Classes\CourseRepository;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseInstructorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseMentorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\CourseBatch\Repositories\Classes\CourseBatchesRepository;
use Modules\CourseBatch\Repositories\Classes\EdmingleBatchRepository;
use Modules\CourseBatch\Repositories\Interfaces\CourseBatchesRepositoryInterface;
use Modules\CourseBatch\Repositories\Interfaces\EdmingleBatchRepositoryInterface;
use Modules\CourseCategory\Repositories\Classes\CourseCategoryRepository;
use Modules\CourseCategory\Repositories\Interfaces\CourseCategoryRepositoryInterface;
use Modules\CourseCategoryCriteria\Repositories\Classes\CourseCategoryCriteriaRepository;
use Modules\CourseCategoryCriteria\Repositories\Interfaces\CourseCategoryCriteriaRepositoryInterface;
use Modules\CourseCompletionMaster\Repositories\Classes\CourseCompletionMasterRepository;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;
use Modules\CourseCriteria\Repositories\Classes\CourseCriteriaRepository;
use Modules\CourseCriteria\Repositories\Interfaces\CourseCriteriaRepositoryInterface;
use Modules\CourseFaq\Repositories\Classes\CourseFaqRepository;
use Modules\CourseFaq\Repositories\Interfaces\CourseFaqRepositoryInterface;
use Modules\CoursePlanType\Repositories\Classes\CoursePlanTypeRepository;
use Modules\CoursePlanType\Repositories\Interfaces\CoursePlanTypeRepositoryInterface;
use Modules\EmailTemplate\Repositories\Classes\EmailTemplateRepository;
use Modules\EmailTemplate\Repositories\Interfaces\EmailTemplateRepositoryInterface;
use Modules\Enrollment\Repositories\Classes\EnrollmentCSVReportRepository;
use Modules\Enrollment\Repositories\Classes\EnrollmentQuestionAnswerRepository;
use Modules\Enrollment\Repositories\Classes\EnrollmentQuestionRepository;
use Modules\Enrollment\Repositories\Classes\EnrollmentRepository;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentCSVReportRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionAnswerRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Evaluator\Repositories\Classes\EvaluatorRepository;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Classes\EvaluatorCSATFormReasonMapingRepository;
use Modules\EvaluatorCSAT\Repositories\Classes\EvaluatorCSATFormReasonRepository;
use Modules\EvaluatorCSAT\Repositories\Classes\EvaluatorCSATFormRepository;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonMapingRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;
use Modules\InternalNotes\Repositories\Classes\InternalNotesHistoryRepository;
use Modules\InternalNotes\Repositories\Classes\StudentInternalNotesRepository;
use Modules\InternalNotes\Repositories\Interfaces\InternalNotesHistoryRepositoryInterface;
use Modules\InternalNotes\Repositories\Interfaces\StudentInternalNotesRepositoryInterface;
use Modules\JobRole\Repositories\Classes\JobRoleRepository;
use Modules\JobRole\Repositories\Interfaces\JobRoleRepositoryInterface;
use Modules\LawSikho\Repositories\Classes\LawSikhoRepository;
use Modules\LawSikho\Repositories\Classes\StudentRepository as LawSikhoStudentRepository;
use Modules\LawSikho\Repositories\Interfaces\LawSikhoRepositoryInterface;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface as LawSikhoStudentRepositoryInterface;
use Modules\Notification\Repositories\Classes\NotificationRepository;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Modules\NPS\Repositories\Classes\NPSBootcampRepository;
use Modules\NPS\Repositories\Classes\NPSCourseRepository;
use Modules\NPS\Repositories\Classes\NPSFormReasonMapinRepository;
use Modules\NPS\Repositories\Classes\NPSFormReasonRepository;
use Modules\NPS\Repositories\Classes\NPSFormRepository;
use Modules\NPS\Repositories\Classes\NPSPackageRepository;
use Modules\NPS\Repositories\Interfaces\NPSBootcampRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSCourseRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSPackageRepositoryInterface;
use Modules\Package\Repositories\Classes\PackageCourseMappingRepository;
use Modules\Package\Repositories\Classes\PackageRepository;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Classes\CoachRepository;
use Modules\PerformanceCoach\Repositories\Classes\PerformanceCoachCallRepository;
use Modules\PerformanceCoach\Repositories\Classes\StudentForPerformanceCoachRepository;
use Modules\PerformanceCoach\Repositories\Interfaces\CoachRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\PerformanceCoachCallRepositoryInterface;
use Modules\PerformanceCoach\Repositories\Interfaces\StudentForPerformanceCoachRepositoryInterface;
use Modules\PerformanceCoachCSAT\Repositories\Classes\PerformanceCoachCSATFormReasonMapingRepository;
use Modules\PerformanceCoachCSAT\Repositories\Classes\PerformanceCoachCSATFormReasonRepository;
use Modules\PerformanceCoachCSAT\Repositories\Classes\PerformanceCoachCSATFormRepository;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormReasonMapingRepositoryInterface;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormReasonRepositoryInterface;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormRepositoryInterface;
use Modules\Permission\Repositories\Classes\PermissionRepository;
use Modules\Permission\Repositories\Interfaces\PermissionRepositoryInterface;
use Modules\ProjectManagement\Repositories\Classes\ProjectCategoryRepository;
use Modules\ProjectManagement\Repositories\Classes\ProjectMentorRepository;
use Modules\ProjectManagement\Repositories\Classes\ProjectRepository;
use Modules\ProjectManagement\Repositories\Classes\ProjectTaskStudentFileRepository;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectCategoryRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectMentorRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectRepositoryInterface;
use Modules\ProjectManagement\Repositories\Interfaces\ProjectTaskStudentFilesRepositoryInterface;
use Modules\ReferralSystem\Repositories\Classes\ReferralSystemRepository;
use Modules\ReferralSystem\Repositories\Interfaces\ReferralSystemInterfaceRepository;
use Modules\Result\Repositories\Classes\CourseFeaturedAssignmentMappingRepository;
use Modules\Result\Repositories\Classes\ResultExerciseScoreRepository;
use Modules\Result\Repositories\Classes\ResultRepository;
use Modules\Result\Repositories\Interfaces\CourseFeaturedAssignmentMappingRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Modules\Role\Repositories\Classes\ModelHasRoleRepository;
use Modules\Role\Repositories\Classes\RoleRepository;
use Modules\Role\Repositories\Interfaces\ModelHasRoleRepositoryInterface;
use Modules\Role\Repositories\Interfaces\RoleRepositoryInterface;
use Modules\State\Repositories\Classes\StateRepository;
use Modules\State\Repositories\Interfaces\StateRepositoryInterface;
use Modules\Student\Repositories\Classes\StudentRepository;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\StudentAssignment\Repositories\Classes\StudentAssignmentRepository;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\StudentBookACall\Repositories\Classes\EventRepository;
use Modules\StudentClasses\Repositories\Classes\StudentClassesRepository;
use Modules\StudentClasses\Repositories\Interfaces\StudentClassesRepositoryInterface;
use Modules\StudentDashboard\Repositories\Classes\StudentDashboardRepository;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Modules\StudentDegree\Repositories\Classes\StudentDegreeRepository;
use Modules\StudentDegree\Repositories\Interfaces\StudentDegreeRepositoryInterface;
use Modules\StudentFrontendEnrollment\Repositories\Classes\StudentFrontendEnrollmentRepository;
use Modules\StudentFrontendEnrollment\Repositories\Interfaces\StudentFrontendEnrollmentRepositoryInterface;
use Modules\StudentMyCourses\Repositories\Classes\StudentMyCoursesRepository;
use Modules\StudentMyCourses\Repositories\Interfaces\StudentMyCoursesRepositoryInterface;
use Modules\StudentNotifications\Repositories\Classes\StudentNotificationsRepository;
use Modules\StudentNotifications\Repositories\Interfaces\StudentNotificationsRepositoryInterface;
use Modules\StudentProfile\Repositories\Classes\StudentProfileRepository;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use Modules\StudentResults\Repositories\Classes\StudentResultsRepository;
use Modules\StudentResults\Repositories\Interfaces\StudentResultsRepositoryInterface;
use Modules\StudentUniversity\Repositories\Classes\StudentUniversityRepository;
use Modules\StudentUniversity\Repositories\Interfaces\StudentUniversityRepositoryInterface;
use Modules\Topic\Repositories\Classes\TopicDocDetailRepository;
use Modules\Topic\Repositories\Classes\TopicRepository;
use Modules\Topic\Repositories\Interfaces\TopicDocDetailRepositoryInterface;
use Modules\Topic\Repositories\Interfaces\TopicRepositoryInterface;
use Modules\User\Repositories\Interfaces\JobRoleMappingRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserEmailRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Modules\User\Repositories\RepositoryClasses\JobRoleMappingRepository;
use Modules\User\Repositories\RepositoryClasses\UserEmailRepository;
use Modules\User\Repositories\RepositoryClasses\UserRepository;
use Modules\StudentBookACall\Repositories\Classes\InstructorRepository;
use Modules\StudentBookACall\Repositories\Classes\MeetingRepository;
use Modules\StudentBookACall\Repositories\Classes\PersonalMeetingRepository;
use Modules\StudentBookACall\Repositories\Classes\StudentMeetingRepository;
use Modules\StudentBookACall\Repositories\Classes\StudentTeamRepository;
use Modules\StudentBookACall\Repositories\Classes\TeamInstructorRepository;
use Modules\StudentBookACall\Repositories\Classes\TeamsRepository;
use Modules\StudentBookACall\Repositories\Interfaces\EventRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\InstructorRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\MeetingRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\PersonalMeetingRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\StudentMeetingRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\StudentTeamRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\TeamInstructorRepositoryInterface;
use Modules\StudentBookACall\Repositories\Interfaces\TeamsRepositoryInterface;
use Modules\StudentDashboardManagement\Repositories\Classes\StudentDashboardManagementRepository;
use Modules\StudentDashboardManagement\Repositories\Interfaces\StudentDashboardManagementRepositoryInterface;




class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(BaseRepositoryInterface::class, BaseRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(
            JobRoleMappingRepositoryInterface::class,
            JobRoleMappingRepository::class
        );

        $this->app->bind(
            UserEmailRepositoryInterface::class,
            UserEmailRepository::class
        );


        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(
            PermissionRepositoryInterface::class,
            PermissionRepository::class
        );
        $this->app->bind(
            CourseBatchesRepositoryInterface::class,
            CourseBatchesRepository::class
        );
        $this->app->bind(
            BootcampRepositoryInterface::class,
            BootcampRepository::class
        );
        $this->app->bind(
            CourseRepositoryInterface::class,
            CourseRepository::class
        );
        $this->app->bind(
            CourseCategoryRepositoryInterface::class,
            CourseCategoryRepository::class
        );
        $this->app->bind(
            CourseCriteriaRepositoryInterface::class,
            CourseCriteriaRepository::class
        );
        $this->app->bind(
            CourseCategoryCriteriaRepositoryInterface::class,
            CourseCategoryCriteriaRepository::class
        );
        $this->app->bind(
            CourseFaqRepositoryInterface::class,
            CourseFaqRepository::class
        );
        $this->app->bind(
            TopicRepositoryInterface::class,
            TopicRepository::class
        );
        $this->app->bind(
            TopicDocDetailRepositoryInterface::class,
            TopicDocDetailRepository::class
        );
        $this->app->bind(
            CourseEvaluatorMappingRepositoryInterface::class,
            CourseEvaluatorMappingRepository::class
        );
        $this->app->bind(
            CourseMentorMappingRepositoryInterface::class,
            CourseMentorMappingRepository::class
        );
        $this->app->bind(
            PackageRepositoryInterface::class,
            PackageRepository::class
        );
        $this->app->bind(
            PackageCourseMappingRepositoryInterface::class,
            PackageCourseMappingRepository::class
        );
        $this->app->bind(TagRepositoryInterface::class, TagRepository::class);
        $this->app->bind(
            AssignmentRepositoryInterface::class,
            AssignmentRepository::class
        );
        $this->app->bind(
            CoursePlanTypeRepositoryInterface::class,
            CoursePlanTypeRepository::class
        );
        $this->app->bind(
            StudentRepositoryInterface::class,
            StudentRepository::class
        );

        $this->app->bind(
            InternalNotesHistoryRepositoryInterface::class,
            InternalNotesHistoryRepository::class
        );

        $this->app->bind(
            StudentInternalNotesRepositoryInterface::class,
            StudentInternalNotesRepository::class
        );
        $this->app->bind(
            NPSFormRepositoryInterface::class,
            NPSFormRepository::class
        );
        $this->app->bind(
            NPSFormReasonRepositoryInterface::class,
            NPSFormReasonRepository::class
        );

        $this->app->bind(
            NPSFormReasonMapinRepositoryInterface::class,
            NPSFormReasonMapinRepository::class
        );

        $this->app->bind(
            EnrollmentRepositoryInterface::class,
            EnrollmentRepository::class
        );
        $this->app->bind(
            EnrollmentCSVReportRepositoryInterface::class,
            EnrollmentCSVReportRepository::class
        );
        $this->app->bind(
            EnrollmentQuestionRepositoryInterface::class,
            EnrollmentQuestionRepository::class
        );
        $this->app->bind(
            EnrollmentQuestionAnswerRepositoryInterface::class,
            EnrollmentQuestionAnswerRepository::class
        );
        $this->app->bind(
            StudentAssignmentRepositoryInterface::class,
            StudentAssignmentRepository::class
        );
        $this->app->bind(
            ResultRepositoryInterface::class,
            ResultRepository::class
        );
        $this->app->bind(
            ResultExerciseScoreRepositoryInterface::class,
            ResultExerciseScoreRepository::class
        );
        $this->app->bind(
            ModelHasRoleRepositoryInterface::class,
            ModelHasRoleRepository::class
        );
        $this->app->bind(
            JobRoleRepositoryInterface::class,
            JobRoleRepository::class
        );
        $this->app->bind(
            CountryRepositoryInterface::class,
            CountryRepository::class
        );
        $this->app->bind(
            StateRepositoryInterface::class,
            StateRepository::class
        );
        $this->app->bind(
            StudentUniversityRepositoryInterface::class,
            StudentUniversityRepository::class
        );
        $this->app->bind(
            StudentDegreeRepositoryInterface::class,
            StudentDegreeRepository::class
        );
        $this->app->bind(
            ClassCSATFormRepositoryInterface::class,
            ClassCSATFormRepository::class
        );
        $this->app->bind(
            ClassCSATFormReasonRepositoryInterface::class,
            ClassCSATFormReasonRepository::class
        );
        $this->app->bind(
            ClassCSATFormReasonMapingRepositoryInterface::class,
            ClassCSATFormReasonMapingRepository::class
        );
        $this->app->bind(
            AssignmentCSATFormRepositoryInterface::class,
            AssignmentCSATFormRepository::class
        );
        $this->app->bind(
            AssignmentCSATFormReasonsRepositoryInterface::class,
            AssignmentCSATFormReasonsRepository::class
        );
        $this->app->bind(
            AssignmentCSATFormReasonsMappingRepositoryInterface::class,
            AssignmentCSATFormReasonsMappingRepository::class
        );
        $this->app->bind(
            EvaluatorCSATFormRepositoryInterface::class,
            EvaluatorCSATFormRepository::class
        );
        $this->app->bind(
            EvaluatorCSATFormReasonRepositoryInterface::class,
            EvaluatorCSATFormReasonRepository::class
        );
        $this->app->bind(
            EvaluatorCSATFormReasonMapingRepositoryInterface::class,
            EvaluatorCSATFormReasonMapingRepository::class
        );
        $this->app->bind(
            PerformanceCoachCSATFormRepositoryInterface::class,
            PerformanceCoachCSATFormRepository::class
        );
        $this->app->bind(
            PerformanceCoachCSATFormReasonRepositoryInterface::class,
            PerformanceCoachCSATFormReasonRepository::class
        );
        $this->app->bind(
            PerformanceCoachCSATFormReasonMapingRepositoryInterface::class,
            PerformanceCoachCSATFormReasonMapingRepository::class
        );
        $this->app->bind(
            EvaluatorRepositoryInterface::class,
            EvaluatorRepository::class
        );

        $this->app->bind(
            AssignmentLogRepositoryInterface::class,
            AssignmentLogRepository::class
        );

        $this->app->bind(
            AssignmentLogMappingRepositoryInterface::class,
            AssignmentLogMappingRepository::class
        );

        $this->app->bind(
            NotificationRepositoryInterface::class,
            NotificationRepository::class
        );

        $this->app->bind(
            StudentResultsRepositoryInterface::class,
            StudentResultsRepository::class
        );

        $this->app->bind(
            CourseFeaturedAssignmentMappingRepositoryInterface::class,
            CourseFeaturedAssignmentMappingRepository::class
        );

        $this->app->bind(
            CourseCompletionMasterRepositoryInterface::class,
            CourseCompletionMasterRepository::class
        );
        $this->app->bind(
            EmailTemplateRepositoryInterface::class,
            EmailTemplateRepository::class
        );
        $this->app->bind(
            ClassRepositoryInterface::class,
            ClassRepository::class
        );
        $this->app->bind(
            ProjectRepositoryInterface::class,
            ProjectRepository::class
        );
        $this->app->bind(
            ProjectCategoryRepositoryInterface::class,
            ProjectCategoryRepository::class
        );
        $this->app->bind(
            ProjectMentorRepositoryInterface::class,
            ProjectMentorRepository::class
        );
        $this->app->bind(
            ProjectTaskStudentFilesRepositoryInterface::class,
            ProjectTaskStudentFileRepository::class
        );
        $this->app->bind(
            StudentProfileRepositoryInterface::class,
            StudentProfileRepository::class
        );

        $this->app->bind(
            StudentDashboardRepositoryInterface::class,
            StudentDashboardRepository::class
        );

        $this->app->bind(
            StudentClassesRepositoryInterface::class,
            StudentClassesRepository::class
        );

        $this->app->bind(
            StudentMyCoursesRepositoryInterface::class,
            StudentMyCoursesRepository::class
        );

        $this->app->bind(
            StudentFrontendEnrollmentRepositoryInterface::class,
            StudentFrontendEnrollmentRepository::class
        );

        $this->app->bind(
            StudentNotificationsRepositoryInterface::class,
            StudentNotificationsRepository::class
        );

        $this->app->bind(
            LawSikhoStudentRepositoryInterface::class,
            LawSikhoStudentRepository::class
        );

        $this->app->bind(
            LawSikhoRepositoryInterface::class,
            LawSikhoRepository::class
        );

        $this->app->bind(
            BookMasterRepositoryInterface::class,
            BookMasterRepository::class
        );

        $this->app->bind(
            BookCourseMappingRepositoryInterface::class,
            BookCourseMappingRepository::class
        );

        $this->app->bind(
            BookDeliveryLogRepositoryInterface::class,
            BookDeliveryLogRepository::class
        );

        $this->app->bind(
            StudentForPerformanceCoachRepositoryInterface::class,
            StudentForPerformanceCoachRepository::class
        );

        $this->app->bind(
            PerformanceCoachCallRepositoryInterface::class,
            PerformanceCoachCallRepository::class
        );

        $this->app->bind(
            CoachRepositoryInterface::class,
            CoachRepository::class
        );

        $this->app->bind(
            PerformanceCoachCallRepositoryInterface::class,
            PerformanceCoachCallRepository::class
        );

        $this->app->bind(
            ReferralSystemInterfaceRepository::class,
            ReferralSystemRepository::class
        );
        $this->app->bind(
            CourseInstructorMappingRepositoryInterface::class,
            CourseInstructorMappingRepository::class

        );

        $this->app->bind(
            InstructorRepositoryInterface::class,
            InstructorRepository::class
        );

        $this->app->bind(
            MeetingRepositoryInterface::class,
            MeetingRepository::class
        );
        $this->app->bind(
            TeamsRepositoryInterface::class,
            TeamsRepository::class
        );
        $this->app->bind(
            EventRepositoryInterface::class,
            EventRepository::class
        );

        $this->app->bind(
            StudentMeetingRepositoryInterface::class,
            StudentMeetingRepository::class

        );

        $this->app->bind(
            StudentDashboardManagementRepositoryInterface::class,
            StudentDashboardManagementRepository::class
        );

        $this->app->bind(
            PersonalMeetingRepositoryInterface::class,
            PersonalMeetingRepository::class

        );

        $this->app->bind(
         NPSBootcampRepositoryInterface::class,
         NPSBootcampRepository::class
        );

        $this->app->bind(
            NPSPackageRepositoryInterface::class,
            NPSPackageRepository::class
        );

        $this->app->bind(
            NPSCourseRepositoryInterface::class,
            NPSCourseRepository::class
        );

        $this->app->bind(
            TeamInstructorRepositoryInterface::class,
            TeamInstructorRepository::class
        );

         $this->app->bind(
            StudentTeamRepositoryInterface::class,
            StudentTeamRepository::class
        );

        $this->app->bind(
            EdmingleBatchRepositoryInterface::class,
            EdmingleBatchRepository::class
        );
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
