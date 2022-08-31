<?php

namespace App\Console\Commands\LiveDbSeeding;

use Illuminate\Console\Command;
use Modules\Enrollment\Entities\Enrollment;

class UpdateEnrollmentTypeAfterMigration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update:enrollment-type';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command will update the type of enrollments after migration';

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
        $this->updateTheCourseEnrollmentType();
        $this->updateTheBootcampEnrollmentType();
        $this->updateThePackageEnrollmentType();
        $this->updateThePackageBatchEnrollmentType();
        return 0;
    }

    private function updateTheCourseEnrollmentType(): void
    {
        Enrollment::query()
            ->select(['id', 'type', 'batch_assigning_eligibility'])
            ->where(function ($query) {
                $query
                    ->whereNull('package_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name');
            })
            ->update([
                'type' => Enrollment::NORMAL_ENROLLMENT,
                'batch_assigning_eligibility' => Enrollment::NOT_ELIGIBLE
            ]);
    }

    private function updateTheBootcampEnrollmentType(): void
    {
        Enrollment::query()
            ->where('bootcamp_id', 0)
            ->where('bootcamp_name', '')
            ->whereNull('package_id')
            ->update(['bootcamp_id' => null, 'bootcamp_name' => null]);

        Enrollment::query()
            ->select(['id', 'type', 'batch_assigning_eligibility'])
            ->where(function ($query) {
                $query
                    ->whereNull('package_id')
                    ->whereNotNull('bootcamp_id')
                    ->whereNotNull('bootcamp_name');
            })
            ->update([
                'type' => Enrollment::BOOTCAMP_ENROLLMENT,
                'batch_assigning_eligibility' => Enrollment::NOT_ELIGIBLE
            ]);
    }

    private function updateThePackageEnrollmentType(): void
    {
        Enrollment::query()
            ->select(['id', 'type'])
            ->where(function ($query) {
                $query
                    ->whereNotNull('package_id')
                    ->whereNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name');
            })
            ->update(['type' => Enrollment::PACKAGE_ENROLLMENT]);
    }

    private function updateThePackageBatchEnrollmentType(): void
    {
        Enrollment::query()
            ->select(['id', 'type', 'batch_assigning_eligibility'])
            ->where(function ($query) {
                $query
                    ->whereNotNull('package_id')
                    ->whereNotNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name');
            })
            ->update([
                'type' => Enrollment::PACKAGE_BATCH_ENROLLMENT,
                'batch_assigning_eligibility' => Enrollment::NOT_ELIGIBLE
            ]);
    }
}
