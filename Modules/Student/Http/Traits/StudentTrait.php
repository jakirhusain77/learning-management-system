<?php

namespace Modules\Student\Http\Traits;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionAnswerRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionRepositoryInterface;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Resources\StudentCustomSearchResource;
use Modules\Student\Http\Resources\StudentResource;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

trait StudentTrait
{
    protected StudentRepositoryInterface $studentRepo;
    protected TagRepositoryInterface $tagRepo;
    private EnrollmentQuestionRepositoryInterface $enrollmentQuestionRepo;
    private EnrollmentQuestionAnswerRepositoryInterface $enrollmentQuestionAnswerRepo;

    public function __construct(
        StudentRepositoryInterface $studentRepo,
        TagRepositoryInterface $tagRepo,
        EnrollmentQuestionRepositoryInterface $enrollmentQuestionRepo,
        EnrollmentQuestionAnswerRepositoryInterface $enrollmentQuestionAnswerRepo
    ) {
        $this->studentRepo = $studentRepo;
        $this->tagRepo = $tagRepo;
        $this->enrollmentQuestionRepo = $enrollmentQuestionRepo;
        $this->enrollmentQuestionAnswerRepo = $enrollmentQuestionAnswerRepo;
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return apiResponse($this->studentRepo->searchStudents());
    }

    /**
     * @return string
     */
    public function generateRegistrationCode(): string
    {
        $lastStudent = $this->studentRepo->last(['id']);

        if ($lastStudent !== null) {
            return 'ST-WQ' . $lastStudent->id;
        }
        return 'ST-WQ-1000';
    }

    /**
     * @param $request
     * @return string
     */
    public function generatePassword($request): string
    {
        $password = Str::random(8);
        Mail::to($request->email)->queue(
            new StudentPasswordGeneration([
                'full_name' => $request->full_name,
                'password' => $password
            ])
        );
        return Hash::make($password);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function searchCustom(): AnonymousResourceCollection
    {
        return StudentCustomSearchResource::collection(
            $this->studentRepo->searchStudentsWithCustomResponse()
        );
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function show_profile(Student $student): JsonResponse
    {
        return apiResponse([
            'profile' => StudentResource::make($student)
        ]);
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function show_enrollment_form_data(Student $student): JsonResponse
    {
        $questions = $this->enrollmentQuestionRepo->allWithOutPagination();
        return apiResponse([
            'enrollment_form_data' => $questions->map(function ($question) use (
                $student
            ) {
                return [
                    'question' => $question->question,
                    'answer' => $this->enrollmentQuestionAnswerRepo->specificStudentWithSpecificQuestion(
                        $student->id,
                        $question->id,
                        ['is_other', 'answer']
                    )
                ];
            })
        ]);
    }

    /**
     * @param $request
     * @param $student
     * @return void
     */
    protected function attachTags($request, $student): void
    {
        if ($request->has('tags')) {
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::STUDENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $student->tags()->attach($newTag->id, []);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $student->tags()->attach($tag->id, []);
                }
            }
        }
    }

    /**
     * @param $request
     * @param $student
     * @return void
     */
    protected function syncTags($request, $student): void
    {
        if ($request->has('tags')) {
            $tagIds = collect([]);
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::STUDENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $tagIds->push($newTag->id);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $tagIds->push($tag->id);
                }
            }
            $student->tags()->sync($tagIds->all());
        }
    }

    /**
     * @param Student $student
     * @return Collection
     */
    protected function studentSimpleEnrollment(Student $student): Collection
    {
        return $student
            ->enrollments()
            ->whereNull('package_id')
            ->whereNull('bootcamp_id')
            ->get();
    }

    /**
     * @param Student $student
     * @return Collection|\Illuminate\Support\Collection
     */
    protected function studentPackageEnrollmentPackageNames(
        Student $student
    ): Collection|\Illuminate\Support\Collection {
        return $student
            ->enrollments()
            ->whereNotNull('package_id')
            ->whereNull('bootcamp_id')
            ->get('package_id')
            ->map(function ($student) {
                return $student->package->name;
            })
            ->unique();
    }

    /**
     * @param Student $student
     * @return \Illuminate\Support\Collection
     */
    protected function studentBootcampsEnrollmentBootcampNames(
        Student $student
    ): \Illuminate\Support\Collection {
        return $student
            ->enrollments()
            ->whereNotNull('bootcamp_id')
            ->whereNull('package_id')
            ->get('bootcamp_name')
            ->pluck('bootcamp_name')
            ->unique();
    }
}
