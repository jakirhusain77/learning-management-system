<?php

namespace Modules\Student\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionAnswerRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Requests\StoreStudentRequest;
use Modules\Student\Http\Requests\UpdateStudentRequest;
use Modules\Student\Http\Resources\StudentIndexResource;
use Modules\Student\Http\Resources\StudentResource;
use Modules\Student\Http\Traits\StudentTrait;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Throwable;
use Carbon\Carbon;

class StudentController extends Controller
{
    use StudentTrait, ActivityLog;
    private $requiredWithData = 'required_with:data';

    public function __construct(
        protected StudentRepositoryInterface $studentRepo,
        protected TagRepositoryInterface $tagRepo,
        protected EnrollmentQuestionRepositoryInterface $enrollmentQuestionRepo,
        protected EnrollmentQuestionAnswerRepositoryInterface $enrollmentQuestionAnswerRepo,
        protected EnrollmentRepositoryInterface $enrollmentRepo,
        protected Excel $excel,
        protected StudentAssignmentRepositoryInterface $studentAssignmentRepo
    ) {}

    /**
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
            'data.*.question_id' => [
                $this->requiredWithData,
                'exists:enrollment_questions,id'
            ],
            'data.*.question_operator' => [
                $this->requiredWithData,
                'in:and,or'
            ],
            'data.*.options' => [
                $this->requiredWithData,
                'array'
            ],
            'data.*.options.*' => [
                $this->requiredWithData,
                'string'
            ]
        ])->validate();

        return StudentIndexResource::collection(
            $this->studentRepo->allWithSearch(
                $data['data'] ?? [],
                ['*'],
                [
                    'enrollments' => function ($query) {
                        $query
                            ->with([
                                'batch' => function ($query) {
                                    $query->select(['id', 'batch_date']);
                                },
                                'course' => function ($query) {
                                    $query->select(['id', 'course_name']);
                                },
                                'creator' => function ($query) {
                                    $query->select(['id', 'first_name', 'last_name', 'full_name']);
                                },
                                'batchAssigner' => function ($query) {
                                    $query->select(['id', 'first_name', 'last_name', 'full_name']);
                                },
                                'package' => function ($query) {
                                    $query
                                        ->with(['courses' => function ($query) {
                                            $query->select(['id', 'package_id', 'course_id']);
                                        }]);
                                }
                            ]);
                    },
                    'tags' => function ($query) {
                        $query
                            ->with([
                                'creator' => function ($query) {
                                    $query->select(['id', 'first_name', 'last_name', 'full_name']);
                                },
                                'updater' => function ($query) {
                                    $query->select(['id', 'first_name', 'last_name', 'full_name']);
                                }
                            ]);
                    },
                    // 'enrollments.batch',
                    // 'enrollments.course',
                    // 'enrollments.package.courses',
                    // 'enrollments.creator',
                    // 'enrollments.batchAssigner',
                    // 'tags',
                    // 'tags.creator',
                    // 'tags.updater'
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->studentRepo->allWithSearchTotal(
                    $data['data'] ?? []
                ),
                'active_student' => $this->studentRepo->allWithSearchActiveCount(
                    $data['data'] ?? []
                ),
                'deactive_student' => $this->studentRepo->allWithSearchDeactiveCount(
                    $data['data'] ?? []
                ),
                'range' => $this->calculateRangeForCursor(
                    $data['data'] ?? [],
                    $rows
                )
            ]
        ]);
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function show(Student $student): JsonResponse
    {
        return apiResponse([
            'student' => StudentResource::make($student),
            'enrollment_form_data' => $student
                ->enrollmentQuestionAnswers()
                ->chunkMap(function ($answer) {
                    return [
                        'question' => $answer->question->question,
                        'answer' => $answer->answer
                    ];
                }),
            'enrollments' => EnrollmentResource::collection(
                $this->studentSimpleEnrollment($student)
            ),
            'packages' => $this->studentPackageEnrollmentPackageNames($student),
            'bootcamps' => $this->studentBootcampsEnrollmentBootcampNames(
                $student
            )
        ]);
    }

    /**
     * @param StoreStudentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $student = DB::transaction(function () use ($request) {
            $student = $this->studentRepo->create([
                'full_name' => $request->full_name,
                'reg_code' => ' ',
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->has('password')
                    ? Hash::make($request->password)
                    : $this->generatePassword($request->toArray()),
                'status' => $request->status,
                'kanboard_id' => $request->kanboard_id ?? null,
                'forum_id' => $request->forum_id ?? null,
                'forum_pass' => $request->forum_pass ?? null,
                'forum_access_token' => $request->forum_access_token ?? null,
                'forum_token_time' => $request->forum_token_time ?? null,
                'created_by' => $request->created_by
            ]);
            $student->update([
                'reg_code' => $this->generateRegistrationCode($student->id)
            ]);

            $this->attachTags($request, $student);
            return $student;
        });

        return apiResponse(
            [
                'student' => StudentResource::make($student->fresh())
            ],
            'Student created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateStudentRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateStudentRequest $request, $id): JsonResponse
    {
        if (!($student = $this->studentRepo->findById($id))) {
            return apiResponse([], 'Student Not Found', 'error', 404);
        }

        $request->request->add(['updated_by' => auth()->user()->id]);
        DB::transaction(function () use ($student, $request, $id) {

            $dob = Carbon::parse($student->date_of_birth)->format('d-m-Y');
            // Store Activity Log
            activity()
                ->on($student)
                ->by(auth()->user())
                ->withProperties([
                    'LinkedIn Link' => $student->linked_in_link,
                    'Date of Birth' => $dob,
                    'Father Name' => $student->father_name,
                    'Gender' => $student->gender,
                    'LMS ID' => $student->lms_id
                ])
                ->event('Student Record Upated!')
                ->log("Updated record from LinkedIn:{$student->linked_in_link},
                 DOB: {$dob},
                  Father Name: {$student->father_name},
                   Gender:{$student->gender},
                    LMS ID: {$student->lms_id},
                     Comment: {$request->comment}");

            // Build Updatable Array
            $studentupdate = [
                'linked_in_link' => $request->linked_in_link ?? null,
                'date_of_birth' => $request->date_of_birth ? Carbon::parse($request->date_of_birth)
                    ->format('Y-m-d') : null,
                'father_name' => $request->father_name ?? null,
                'gender' => $request->gender ?? null,
                'lms_id' => $request->lms_id ?? null,
            ];

            // Update Record
            $this->studentRepo->update(
                $id,
                $studentupdate
            );

            // Add Tags
            $this->syncTags($request, $student);
            if ($request->has('remove_tags')) {
                $student->tags()->detach();
            }
        });

        $this->triggerEventforUpdate($student, 'Profile.Update.By.Admin', $request->comment);

        // Return response
        return apiResponse(
            [
                'student' => StudentResource::make($student->fresh())
            ],
            'Student updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy($id): JsonResponse
    {
        if (!($student = $this->studentRepo->findById($id))) {
            return apiResponse([], 'Student Not Found', 'error', 404);
        }
        DB::transaction(function () use ($id, $student) {
            $student->tags()->sync([]);
            $this->studentRepo->delete($id);
        });
        return apiResponse([], 'Student deleted successfully');
    }
}
