<?php

namespace Modules\StudentDashboard\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\LawSikho\Http\Traits\StudentTrait;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\StudentDashboardManagement\Http\Traits\StudentDashboardManagementTrait;

class UpdateSequenceId implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, StudentDashboardManagementTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected $studentId, protected $subjectId, protected $subjectType)
    {
        $this->studentId = $studentId;
        $this->subjectId = $subjectId; 
        $this->subjectType = $subjectType;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $subjectType = $this->getSubjectType($this->subjectType);

        $getAllParentSteps = StudentDashboardJourneyStepsMapping::where('subject_id', $this->subjectId)
            ->where('subject_type', $subjectType)
            ->where('student_id', $this->studentId)
            ->orderBy('created_at', 'asc')
            ->select('step_parent_id', 'step_parent_sequence_id')
            ->get();

        if (empty($getAllParentSteps)) {
            return;
        }

        $getAllParentSteps = $getAllParentSteps->unique('step_parent_id');


        // Extract unique step_parent_ids for the next query
        $parentStepIds = $getAllParentSteps->pluck('step_parent_id')->unique()->toArray();
        // Fetch sequence_id for parent steps
        $getAllParentStepsSequenceId = StudentDashboardJourneyStep::whereIn('id', $parentStepIds)
            ->pluck('sequence_id', 'id') // [step_parent_id => sequence_id]
            ->toArray();

        // Compare and update where sequence IDs differ
        foreach ($getAllParentSteps as $step) {
            $stepParentId = $step->step_parent_id;
            $parentStepSequenceId = $step->step_parent_sequence_id;

            // If sequence_id exists and it's different from the mapping's step_parent_sequence_id
            if (isset($getAllParentStepsSequenceId[$stepParentId]) && 
                $parentStepSequenceId != $getAllParentStepsSequenceId[$stepParentId]) {

                // Update the sequence ID in the mapping table
                StudentDashboardJourneyStepsMapping::where('student_id', $this->studentId)
                    ->where('step_parent_id', $stepParentId)
                    ->update(['step_parent_sequence_id' => $getAllParentStepsSequenceId[$stepParentId]]);

                \Log::info("Updated step_parent_sequence_id for step_parent_id {$stepParentId} to {$getAllParentStepsSequenceId[$stepParentId]}");
            } else {
                \Log::info("No update needed for step_parent_id {$stepParentId}");
            }
        }

        \Log::info('Comparison and updates completed successfully.');

       
    }
}
