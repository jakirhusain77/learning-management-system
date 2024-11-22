<?php

namespace Modules\StudentDashboardManagement\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class UpdateStepsForOldStudents implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected  $data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            if ($this->data['type'] == 2) {
                $this->UpdateStepsForCourseStudetns($this->data);
            } elseif($this->data['type'] == 3) {
                $this->UpdateStepsForBootcampStudetns($this->data);
            } elseif($this->data['type'] == 4) {
                $this->UpdateStepsForPackageStudetns($this->data);
            } elseif($this->data['type'] == 5 && isset($this->data['subjectId'])){
                $this->UpdateStepsForCourseCategory($this->data);
            }
        } catch (\Exception $e) {
            \Log::error('Exception caught in handle method: ' . $e->getMessage());
        }   
        
    }
    
    /**
     * This function will update the steps for course for old students
     */
    public function UpdateStepsForCourseStudetns($data) 
    {
        try{
            if(!isset($data['subjectId'])) {
                $getAllcourses = StudentDashboardJourneyStep::where('type', StudentDashboardJourneyStep::TYPE_COURSE)
                    ->pluck('stepable_id')
                    ->toArray();

                $getAllActiveCourses = Course::where('status', 1)
                    ->pluck('id')
                    ->toArray();
                $fetchAllCourses = array_diff($getAllActiveCourses, $getAllcourses);
                foreach ($fetchAllCourses as $course) {
                    $this->data['subjectId'] = $course;
                    $this->UpdateStepsForCourseStudetns($this->data);
                }
            } else {
            $courseId = $data['subjectId'];

            $studentIds = Enrollment::where('dashboard_journey_steps', '!=', null)
                ->where('course_id', $courseId)
                ->where('type', 1)
                ->pluck('student_id')
                ->toArray();

            if (empty($studentIds)) {
                return;
            }

            // Retrieve all journey steps with a single query
            $CourseJourneySteps = StudentDashboardJourneyStep::where('is_published', 1)
                ->where('stepable_id', $courseId)
                ->where('type', StudentDashboardJourneyStep::TYPE_COURSE)
                ->where('is_for_old', 1)
                ->orderBy('sequence_id') // Order by sequence_id to ensure correct order
                ->get();

            // Create a new collection to hold formatted steps
            $formattedJourneySteps = collect();

            // Iterate over all journey steps and ensure proper ordering
            $mainSteps = $CourseJourneySteps->where('parent_id', null)->sortBy('sequence_id');
            foreach ($mainSteps as $mainStep) {
            // Add the main step
            $formattedJourneySteps->push($mainStep);

            // Find and add substeps immediately after the main step
            $subSteps = $CourseJourneySteps->where('parent_id', $mainStep->id)->sortBy('sequence_id');
            foreach ($subSteps as $subStep) {
                $formattedJourneySteps->push($subStep);
            }
            }


            foreach ($studentIds as $studentId) {
                $savedJourneySteps = Enrollment::where('student_id', $studentId)
                    ->where('course_id', $courseId)
                    ->first();

                $studentCompletedSteps = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
                    ->where('subject_id', $courseId)
                    ->where('subject_type', Course::class)
                    ->where('status', 1)
                    ->pluck('step_id')
                    ->toArray();
                
                if (empty($studentCompletedSteps)) {
                    \Log::info('studentCompletedSteps is empty');
                    $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                    $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                } else {
                    $maxCompletedStepId = max($studentCompletedSteps);

                    $parentId = StudentDashboardJourneyStep::where('id', $maxCompletedStepId)
                        ->pluck('parent_id')
                        ->first();

                    $parentSequenceId = StudentDashboardJourneyStep::where('id', $parentId)
                        ->pluck('sequence_id')
                        ->first();


                    foreach ($formattedJourneySteps as $step) {
                        // Highlight steps if they are "newer" based on sequence rules
                        if (empty($step->parent_id) && $step->sequence_id < $parentSequenceId) {
                            $step->mark_highlight = 1;
                        } else {
                            $step->mark_highlight = 0;
                        }
                    }

                    // Optionally convert the modified steps to JSON and save back to enrollment
                    $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                    $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                }
            }
        }
        } catch (\Exception $e) {
            \Log::error('Failed to update steps for course students: ' . $e->getMessage());
        }
            
        
    }
    
    /**
     * This function will update the steps for bootcamp for old students
     */
    public function UpdateStepsForBootcampStudetns($data)
    {
        try {
            if(!isset($data['subjectId'])) {
                $getAllBootcamps = StudentDashboardJourneyStep::where('type', StudentDashboardJourneyStep::TYPE_BOOTCAMP)
                    ->pluck('stepable_id')
                    ->toArray();
                if(count($getAllBootcamps) > 0) {
                    $this->updateOnlyForBootcamp($this->data);
                }else{
                    $getAllActiveBootcamps = Bootcamp::pluck('id')
                        ->toArray();
                    $fetchAllBootcamps = array_diff($getAllActiveBootcamps, $getAllBootcamps);
                    foreach ($fetchAllBootcamps as $bootcamp) {
                        $this->data['subjectId'] = $bootcamp;
                        $this->UpdateStepsForBootcampStudetns($this->data);
                    }
                }
            } else{
            $bootcampId = $data['subjectId'];
            $studentIds = Enrollment::where('dashboard_journey_steps', '!=', null)
                ->where('bootcamp_id', $bootcampId)
                ->pluck('student_id')
                ->groupBy('student_id')
                ->toArray();


                if (empty($studentIds)) {
                    return;
                }
                // get the steps for bootcamp
                $CourseJourneySteps = StudentDashboardJourneyStep::where('status', StudentDashboardJourneyStep::ACTIVE)
                ->where('is_published', 1)
                ->where('stepable_id', $bootcampId)
                ->where('type', StudentDashboardJourneyStep::TYPE_BOOTCAMP)
                ->where('is_for_old', 1)
                ->orderBy('sequence_id') // Order by sequence_id to ensure correct order
                ->get();


                // Create a new collection to hold formatted steps
                $formattedJourneySteps = collect();

                // Iterate over all journey steps and ensure proper ordering
                $mainSteps = $CourseJourneySteps->where('parent_id', null)->sortBy('sequence_id');
                foreach ($mainSteps as $mainStep) {
                // Add the main step
                $formattedJourneySteps->push($mainStep);

                // Find and add substeps immediately after the main step
                $subSteps = $CourseJourneySteps->where('parent_id', $mainStep->id)->sortBy('sequence_id');
                foreach ($subSteps as $subStep) {
                    $formattedJourneySteps->push($subStep);
                }
                }

                foreach ($studentIds as $studentId) {
                    $savedJourneySteps = Enrollment::where('student_id', $studentId)
                        ->where('bootcamp_id', $bootcampId)
                        ->first();

                    $studentCompletedSteps = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
                        ->where('subject_id', $bootcampId)
                        ->where('subject_type', Bootcamp::class)
                        ->where('status', 1)
                        ->pluck('step_id')
                        ->toArray();
                        if (empty($studentCompletedSteps)) {
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        } else {
                            $maxCompletedStepId = max($studentCompletedSteps);
        
                            $parentId = StudentDashboardJourneyStep::where('id', $maxCompletedStepId)
                                ->pluck('parent_id')
                                ->first();
        
                            $parentSequenceId = StudentDashboardJourneyStep::where('id', $parentId)
                                ->pluck('sequence_id')
                                ->first();
        
                            foreach ($formattedJourneySteps as $step) {
                                // Highlight steps if they are "newer" based on sequence rules
                                if (empty($step->parent_id) && $step->sequence_id < $parentSequenceId) {
                                    $step->mark_highlight = 1;
                                } else {
                                    $step->mark_highlight = 0;
                                }
                            }
        
                            // Optionally convert the modified steps to JSON and save back to enrollment
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        }
                }
            }


        } catch (\Exception $e) {
            \Log::error('Failed to update steps for bootcamp students: ' . $e->getMessage());
        }
    }
    
    /**
     * This function will update the steps for package for old students
     */
    public function UpdateStepsForPackageStudetns($data)
    {
        try {
            if(!isset($data['subjectId'])) {
                $getAllPackages = StudentDashboardJourneyStep::where('type', StudentDashboardJourneyStep::TYPE_PACKAGE)
                    ->pluck('stepable_id')
                    ->toArray();
                if(count($getAllPackages) > 0) {
                    $this->updateOnlyForPackage($this->data);
                }else{
                    
                    $getAllActivePackages = Package::pluck('id')
                        ->toArray();
                    $fetchAllPackages = array_diff($getAllActivePackages, $getAllPackages);
                    foreach ($fetchAllPackages as $package) {
                        $this->data['subjectId'] = $package;
                        $this->UpdateStepsForPackageStudetns($this->data);
                    }
                }
            } else{
            $packageId = $data['subjectId'];
            $studentIds = Enrollment::where('dashboard_journey_steps', '!=', null)
                ->where('package_id', $packageId)
                ->pluck('student_id')
                ->toArray();

                if (empty($studentIds)) {    
                    return;
                }
                // get the steps for package
                $CourseJourneySteps = StudentDashboardJourneyStep::where('status', StudentDashboardJourneyStep::ACTIVE)
                ->where('is_published', 1)
                ->where('stepable_id', $packageId)
                ->where('type', StudentDashboardJourneyStep::TYPE_PACKAGE)
                ->where('is_for_old', 1)
                ->orderBy('sequence_id') // Order by sequence_id to ensure correct order
                ->get();

                // Create a new collection to hold formatted steps
                $formattedJourneySteps = collect(); 
                // Iterate over all journey steps and ensure proper ordering
                $mainSteps = $CourseJourneySteps->where('parent_id', null)->sortBy('sequence_id');
                foreach ($mainSteps as $mainStep) {
                // Add the main step
                $formattedJourneySteps->push($mainStep);    
                // Find and add substeps immediately after the main step
                $subSteps = $CourseJourneySteps->where('parent_id', $mainStep->id)->sortBy('sequence_id');
                foreach ($subSteps as $subStep) {
                    $formattedJourneySteps->push($subStep);
                }
                }

                foreach ($studentIds as $studentId) {
                    $savedJourneySteps = Enrollment::where('student_id', $studentId)
                        ->where('package_id', $packageId)
                        ->first();

                    $studentCompletedSteps = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
                        ->where('subject_id', $packageId)
                        ->where('subject_type', Package::class)
                        ->where('status', 1)
                        ->pluck('step_id')
                        ->toArray();
                        if (empty($studentCompletedSteps)) {
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        } else {
                            $maxCompletedStepId = max($studentCompletedSteps);
        
                            $parentId = StudentDashboardJourneyStep::where('id', $maxCompletedStepId)
                                ->pluck('parent_id')
                                ->first();
        
                            $parentSequenceId = StudentDashboardJourneyStep::where('id', $parentId)
                                ->pluck('sequence_id')
                                ->first();
        
                            foreach ($formattedJourneySteps as $step) {
                                // Highlight steps if they are "newer" based on sequence rules
                                if (empty($step->parent_id) && $step->sequence_id < $parentSequenceId) {
                                    $step->mark_highlight = 1;
                                } else {
                                    $step->mark_highlight = 0;
                                }
                            }
        
                            // Optionally convert the modified steps to JSON and save back to enrollment    
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        }
                }
            }

        } catch (\Exception $e) {
            \Log::error('Failed to update steps for package students: ' . $e->getMessage());
        }
    }
    /**
     * This function will update the steps for course category
     */
    public function UpdateStepsForCourseCategory($data)
    {
        if(isset($data['subjectId'])) {
            $getAllCourse = StudentDashboardJourneyStep::where('type', StudentDashboardJourneyStep::TYPE_COURSE)
                ->pluck('stepable_id')
                ->toArray();

            $getAllActiveCourseCategories = Course::where('course_category_id' , $data['subjectId'])
                ->pluck('id')
                ->toArray();

            $fetchAllCourseCategories = array_diff($getAllActiveCourseCategories, $getAllCourse);

            foreach ($fetchAllCourseCategories as $courseCategory) {
                $this->data['subjectId'] = $courseCategory;
                $this->UpdateStepsForCourseStudetns($this->data);
            }
        }
    }
    /**
     * This function will update the steps for all bootcamp if no steps are added for any bootcamps 
     */
    public function updateOnlyForBootcamp($data)
    {
        try{
        $studentIds = Enrollment::whereNotNull('dashboard_journey_steps')
                // ->where('bootcamp_id', $bootcampId)
                ->where('type', Enrollment::BOOTCAMP_ENROLLMENT)
                ->groupBy('student_id')
                ->pluck('student_id')
                ->toArray();


                if (empty($studentIds)) {
                    return;
                }
                // get the steps for bootcamp
                $CourseJourneySteps = StudentDashboardJourneyStep::where('status', StudentDashboardJourneyStep::ACTIVE)
                ->where('is_published', 1)
                // ->where('stepable_id', $bootcampId)
                ->where('type', StudentDashboardJourneyStep::TYPE_BOOTCAMP)
                ->where('is_for_old', 1)
                ->orderBy('sequence_id') // Order by sequence_id to ensure correct order
                ->get();


                // Create a new collection to hold formatted steps
                $formattedJourneySteps = collect();

                // Iterate over all journey steps and ensure proper ordering
                $mainSteps = $CourseJourneySteps->where('parent_id', null)->sortBy('sequence_id');
                foreach ($mainSteps as $mainStep) {
                // Add the main step
                $formattedJourneySteps->push($mainStep);

                // Find and add substeps immediately after the main step
                $subSteps = $CourseJourneySteps->where('parent_id', $mainStep->id)->sortBy('sequence_id');
                foreach ($subSteps as $subStep) {
                    $formattedJourneySteps->push($subStep);
                }
                }

                foreach ($studentIds as $studentId) {
                    $savedJourneySteps = Enrollment::where('student_id', $studentId)
                        // ->where('bootcamp_id', $bootcampId)
                        ->where('type', Enrollment::BOOTCAMP_ENROLLMENT)
                        ->first();

                    $studentCompletedSteps = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
                        // ->where('subject_id', $bootcampId)
                        ->where('subject_type', Bootcamp::class)
                        ->where('status', 1)
                        ->pluck('step_id')
                        ->toArray();
                        if (empty($studentCompletedSteps)) {
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        } else {
                            $maxCompletedStepId = max($studentCompletedSteps);
        
                            $parentId = StudentDashboardJourneyStep::where('id', $maxCompletedStepId)
                                ->pluck('parent_id')
                                ->first();
        
                            $parentSequenceId = StudentDashboardJourneyStep::where('id', $parentId)
                                ->pluck('sequence_id')
                                ->first();
        
                            foreach ($formattedJourneySteps as $step) {
                                // Highlight steps if they are "newer" based on sequence rules
                                if (empty($step->parent_id) && $step->sequence_id < $parentSequenceId) {
                                    $step->mark_highlight = 1;
                                } else {
                                    $step->mark_highlight = 0;
                                }
                            }
        
                            // Optionally convert the modified steps to JSON and save back to enrollment
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        }
                }
        }  catch (\Exception $e) {
            \Log::error('Failed to update steps for bootcamp students: ' . $e->getMessage());
        }
    }

    /**
     * This function will update the steps for all package if no steps are added for any packages
     */
    public function updateOnlyForPackage($data)
    {
        try{
        $studentIds = Enrollment::whereNotNull('dashboard_journey_steps')
                ->where('type', Enrollment::PACKAGE_ENROLLMENT)
                ->groupBy('student_id')
                ->pluck('student_id')
                ->toArray();


                if (empty($studentIds)) {
                    return;
                }

                $CourseJourneySteps = StudentDashboardJourneyStep::where('status', StudentDashboardJourneyStep::ACTIVE)
                ->where('is_published', 1)
                ->where('type', StudentDashboardJourneyStep::TYPE_PACKAGE)
                ->where('is_for_old', 1)
                ->orderBy('sequence_id') // Order by sequence_id to ensure correct order
                ->get();


                // Create a new collection to hold formatted steps
                $formattedJourneySteps = collect();

                // Iterate over all journey steps and ensure proper ordering
                $mainSteps = $CourseJourneySteps->where('parent_id', null)->sortBy('sequence_id');
                foreach ($mainSteps as $mainStep) {
                // Add the main step
                $formattedJourneySteps->push($mainStep);

                // Find and add substeps immediately after the main step
                $subSteps = $CourseJourneySteps->where('parent_id', $mainStep->id)->sortBy('sequence_id');
                foreach ($subSteps as $subStep) {
                    $formattedJourneySteps->push($subStep);
                }
                }

                foreach ($studentIds as $studentId) {
                    $savedJourneySteps = Enrollment::where('student_id', $studentId)
                        // ->where('bootcamp_id', $bootcampId)
                        ->where('type', Enrollment::PACKAGE_ENROLLMENT)
                        ->first();

                    $studentCompletedSteps = StudentDashboardJourneyStepsMapping::where('student_id', $studentId)
                        // ->where('subject_id', $bootcampId)
                        ->where('subject_type', Package::class)
                        ->where('status', 1)
                        ->pluck('step_id')
                        ->toArray();
                        if (empty($studentCompletedSteps)) {
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        } else {
                            $maxCompletedStepId = max($studentCompletedSteps);
        
                            $parentId = StudentDashboardJourneyStep::where('id', $maxCompletedStepId)
                                ->pluck('parent_id')
                                ->first();
        
                            $parentSequenceId = StudentDashboardJourneyStep::where('id', $parentId)
                                ->pluck('sequence_id')
                                ->first();
        
                            foreach ($formattedJourneySteps as $step) {
                                // Highlight steps if they are "newer" based on sequence rules
                                if (empty($step->parent_id) && $step->sequence_id < $parentSequenceId) {
                                    $step->mark_highlight = 1;
                                } else {
                                    $step->mark_highlight = 0;
                                }
                            }
        
                            // Optionally convert the modified steps to JSON and save back to enrollment
                            $CourseJourneyStepsJson = $formattedJourneySteps->toJson();
                            $savedJourneySteps->update(['dashboard_journey_steps' => $CourseJourneyStepsJson]);
                        }
                }
        }  catch (\Exception $e) {
            \Log::error('Failed to update steps for package students: ' . $e->getMessage());
        }
    }
}
