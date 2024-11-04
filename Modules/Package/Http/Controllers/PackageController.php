<?php

namespace Modules\Package\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Package\Http\Requests\Store;
use Modules\Package\Http\Requests\Update;
use Modules\Package\Http\Resources\PackageResource;
use Modules\Package\Http\Resources\PackageShowResource;
use Modules\Package\Http\Resources\SearchPackageResource;
use Modules\Package\Http\Traits\PackageTrait;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;
use Modules\Package\Jobs\PackageCSVDownload;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Modules\Course\Entities\Course;
use Modules\Package\Jobs\PackageUpdateStudent;
use Throwable;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Package\Entities\Package;
use Modules\Package\Entities\PackageCourseMapping;
use Spatie\Activitylog\Models\Activity;

class PackageController extends Controller
{
    use PackageTrait;
    use ActivityLog;

    private PackageRepositoryInterface $packageRepo;
    private PackageCourseMappingRepositoryInterface $packageCourseMappingRepo;
    protected EnrollmentRepositoryInterface $enrollmentRepo;

    public function __construct(
        PackageRepositoryInterface $packageRepo,
        PackageCourseMappingRepositoryInterface $packageCourseMappingRepo,
        EnrollmentRepositoryInterface $enrollmentRepo

    ) {
        $this->packageRepo = $packageRepo;
        $this->packageCourseMappingRepo = $packageCourseMappingRepo;
        $this->enrollmentRepo = $enrollmentRepo;

    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return PackageResource::collection(
            $this->packageRepo->allWithSearch(
                columns: ['*'],
                relations: [
                    'enrollments' => function ($query) {
                        $query
                            ->select(['id', 'package_id', 'student_id'])
                            ->groupBy('student_id');
                    }
                ],

                withCount: ['courses'],
                count: $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->packageRepo->total_package(),
                'total_package' => $this->packageRepo->total_package(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        if (!($package = $this->packageRepo->findById($id))) {
            return $this->apiResponse([], 'Package Not Found', 'error', 404);
        }
        return $this->apiResponse([
            'package' => PackageShowResource::make($package)
        ]);
    }

    /**
     * @param Store $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(Store $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $course = Course::whereIn('id',$request->courses)->get('course_name')->toArray();
        $courses = array_column($course,'course_name');
        $package = DB::transaction(function () use ($request) {
            $package = $this->packageRepo->create(
                $request->only(['name', 'duration_days', 'created_by'])
            );
            if ($request->has('courses')) {
                foreach ($request->courses as $course) {
                    $this->packageCourseMappingRepo->create([
                        'package_id' => $package->id,
                        'course_id' => $course
                    ]);
                }
            }
            return $package;
        });
        Activity::create([
            'log_name' => 'Package Added successfully',
            'description' => "Package added with Package Name : {$request->name} <br> Duration Days : {$request->duration_days} <br> Added Course : " . implode(', ', $courses),

            'subject_type' => Package::class,
            'event' =>  'Package is Added ',
            'subject_id' => $package->id,
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => null
        ]);
        return $this->apiResponse(
            ['package' => PackageResource::make($package)],
            'Package is created successfully',
            statusCode: 201
        );
    }

    /**
     * @param Update $request
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(Update $request, $id): JsonResponse
    {
        if (!$this->packageRepo->findById($id)) {
            return $this->apiResponse([], 'Package Not Found', 'error', 404);
        }
        $package = $this->packageRepo->findById($id);
        $courses[] = PackageCourseMapping::where('package_id',$id)->get('course_id')->toArray();
        $courseIds = array_map(function($item) {
            return ["course_id" => $item["course_id"]];
        }, $courses[0]);
        $courseNames[] = Course::whereIn('id',$courseIds)->get('course_name')->toArray();
        $courseName = $courseNames[0];
        $previousCourseName = array_column($courseName, "course_name");
        $request->request->add(['updated_by' => auth()->user()->id]);
        $course = DB::transaction(function () use ($id, $request) {
            $this->packageRepo->update(
                $id,
                $request->only('name', 'duration_days', 'updated_by')
            );
            if ($request->has('courses')) {
                $allCourses = $this->packageCourseMappingRepo->deleteAllRecordsWithId(
                    $id
                );
                foreach ($request->courses as $course) {
                    $this->packageCourseMappingRepo->create([
                        'package_id' => $id,
                        'course_id' => $course
                    ]);
                }
            }
        });
        $currentCourse = $request->courses;
        $requestedCourse = Course::whereIn('id',$currentCourse)->get('course_name')->toArray();
        $requestedCourses = array_column($requestedCourse, "course_name");
        $addedCourse = array_diff($requestedCourses, $previousCourseName);
        $removedCourse = array_diff($previousCourseName, $requestedCourses);
        $userEmail = auth()->user()->email;
        PackageUpdateStudent::dispatch($request->all(), $id, $this->enrollmentRepo, $this->packageCourseMappingRepo,$userEmail);
        Activity::create([
            'log_name' => 'Package Updated Successfully',
            'description' => "Package updated with previous Package Name : {$package->name} <br> Duration Days : {$package->duration_days} <br> Added Course : ".implode(', ', $addedCourse)." <br> Removed Course : ".implode(', ', $removedCourse),
            'subject_type' => Package::class,
            'event' =>  'Package is Updated ',
            'subject_id' => $id,
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => null
        ]);
        return $this->apiResponse(
            [
                'package' => PackageResource::make(
                    $this->packageRepo->findById($id)
                )
            ],
            'Package updated successfully, Now the students of this package will be enrolled with these new courses are in queue.you will get a mail when this is completed'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->packageRepo->findById($id)) {
            return $this->apiResponse([], 'Package Not Found', 'error', 404);
        }
        DB::transaction(function () use ($id) {
            $this->packageCourseMappingRepo->deleteAllRecordsWithId($id);
            $this->packageRepo->delete($id);
        });
        return $this->apiResponse([], 'Package deleted successfully');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        // return $this->apiResponse($this->packageRepo->searchPackages());
        return SearchPackageResource::collection(
            $this->packageRepo->searchPackages()
        )->additional([
            'meta' => [
                'total' => count($this->packageRepo->searchPackages())
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchPackagesWithArray(): JsonResponse
    {
        return $this->apiResponse(
            $this->packageRepo->searchPackagesWithArray()
        );
    }

    /**
     * @return JsonResponse
     */
    public function searchPackagesWithCourses(): JsonResponse
    {
        return $this->apiResponse(
            $this->packageRepo->searchPackagesWithCourses()
        );
    }
    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
            ])->validate();
            PackageCSVDownload::dispatch(
                $request?->user(),
                $request?->all(),
                $data['data'] ?? []
            )->onQueue('default_medium');
            return apiResponse('', 'Package Csv file exporting started');
    }
}
