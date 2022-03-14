<?php

namespace Modules\StudentAssignment\Http\Traits;

use Illuminate\Database\Eloquent\Model;

trait StudentAssignmentTrait
{
    /**
     * @param $request
     * @param $topicId
     * @return Model
     */
    public function createAssignment($request, $topicId): Model
    {
        return $this->assignmentRepo->create([
            'course_id' => $request['course_id'],
            'assignment_code' => 'AL-' . $request['course_id'],
            'assignment_type' => $request['assignment_type'],
            'topic_id' => $topicId,
            'assignment_download_file' => $request['assignment_download_file'],
            'plagiarism' => $request['plagiarism'],
            'word_count' => $request['word_count'],
            'package_id' => $request['package_id'],
            'created_by' => $request['created_by']
        ]);
    }

    /**
     * @param $request
     * @param $enrollmentId
     * @param $assignmentId
     * @return Model
     */
    public function createStudentAssignment(
        $request,
        $enrollmentId,
        $assignmentId
    ): Model {
        return $this->studentAssignmentRepo->create([
            'enrollment_id' => $enrollmentId,
            'assignment_id' => $assignmentId,
            'submission_last_date' => $request['submission_last_date'],
            'number_of_exercises' => $request['number_of_exercises'],
            'created_by' => $request['created_by']
        ]);
    }
}
