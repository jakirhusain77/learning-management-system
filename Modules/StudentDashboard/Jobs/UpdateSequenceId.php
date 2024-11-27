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
            ->pluck('step_parent_id', 'step_parent_sequence_id') // [parent_step_sequence_id => step_parent_id]
            ->toArray();

        if (empty($getAllParentSteps)) {
            \Log::info('No parent steps found for the given student and subject.');
            return;
        }

        $parentStepIds = array_values($getAllParentSteps);

        // Fetch sequence_id for parent steps
        $getAllParentStepsSequenceId = StudentDashboardJourneyStep::whereIn('id', $parentStepIds)
            ->pluck('sequence_id', 'id') // [step_parent_id => sequence_id]
            ->toArray();

        // Compare and update where sequence IDs differ
        foreach ($getAllParentSteps as $parentStepSequenceId => $stepParentId) {
            if (
                isset($getAllParentStepsSequenceId[$stepParentId]) && // Ensure step_parent_id exists in journey steps
                $parentStepSequenceId != $getAllParentStepsSequenceId[$stepParentId] // Compare sequence IDs
            ) {
                // Update step_parent_sequence_id
                StudentDashboardJourneyStepsMapping::where('student_id', $this->studentId)
                    ->where('step_parent_id', $stepParentId)
                    ->update(['step_parent_sequence_id' => $getAllParentStepsSequenceId[$stepParentId]]);
                
                \Log::info("Updated step_parent_sequence_id for step_parent_id {$stepParentId} to {$getAllParentStepsSequenceId[$stepParentId]}");
            }
        }

        \Log::info('Comparison and updates completed successfully.');

       
    }
}
