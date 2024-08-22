<?php

namespace Modules\Class\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Class\Entities\ClassCourseBatch;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassExpert;
use Modules\Class\Entities\ClassHost;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassPackage;
use Modules\Class\Entities\ClassParticipants;
use Modules\Class\Entities\ClassTopicAndType;
use Modules\Class\Http\Requests\StoreClassRequest;
use Modules\Class\Http\Requests\UpdateClassRequest;
use Modules\Class\Http\Resources\ClassOccurranceDateResource;
use Modules\Class\Http\Resources\ClassParticipantsResource;
use Modules\Class\Http\Resources\ClassResource;
use Modules\Class\Http\Traits\ClassTrait;
use Modules\Class\Jobs\ClassMailJob;
use Modules\Class\Notifications\ClassCreated;
use Modules\Class\Notifications\ClassUpdated;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Zoom;

class ClassController extends Controller
{
    use ClassTrait;

    private const MINUTES = ' minutes';
    private const DATE_FORMAT = 'd-m-Y, H:i:s';
    private const NO_RECORD_FOUND = 'No Record Found';
    

    public function index(): AnonymousResourceCollection
    {
        $rows = (int) request('rows', 15);
        $data = $this->classRepo->allWithSearch(
            ['id', 'class_start', 'class_end', 'csat_link'],
            [
                'classes' => function ($query) {
                    $query->select([
                        'id',
                        'class_name',
                        'duration',
                        'recommended_reading',
                        'status',
                        'zoom_id',
                        'zoom_uuid',
                        'zoom_start_url',
                        'zoom_join_url',
                        'zoom_password',
                        'schedule_changed',
                        'zoom_host_video',
                        'zoom_mute_upon_entry',
                        'request_permission_to_unmute_participants',
                        'zoom_auto_recording',
                        'zoom_account',
                        'RecurrenceData',
                        'created_by'
                    ]);
                },
                'classes.classOccurranceDate' => function ($query) {
                    $query->select(['id', 'class_id', 'created_at']);
                },
                'classes.classCourse.course' => function ($query) {
                    $query->select(['id', 'course_name']);
                },
                'classes.classCourse.classCourseBatch.batch' => function (
                    $query
                ) {
                    $query->select(['id', 'batch_date']);
                },
                'classes.classPackage.package',
                'classes.classExpert',
                'classes.classHost',
                'classes.classTopicAndType',
                'classes.creator' => function ($query) {
                    $query->select(['id', 'full_name', 'email']);
                },
                'classes.zoomUser'
            ],
            $rows
        );
        return ClassOccurranceDateResource::collection($data)->additional([
            'meta' => [
                'cancel_class' => $this->classRepo->getCancelledClass(),
                'upcoming_class' => $this->classRepo->getUpcomingClass(),
                'completed_class' => $this->classRepo->getCompletedClass(),
                'reschedule' => $this->classRepo->getRescheduledClass(),
                'total_student' => 0,
                'present' => 0,
                'absent' => 0,
                'range' => rangeForPagination($data)
            ]
        ]);
    }

    public function indexMetaParticipantsCount(): JsonResponse
    {
        $classIds = $this->classRepo
            ->searchQuery()
            ->whereRelation('classes', 'status', Classes::ONN)
            ->select(['class_id'])
            ->get()
            ->pluck('class_id')
            ->all();

        return apiResponse([
            'total_student' => ClassParticipants::query()
                ->whereIn('class_id', $classIds)
                ->count(),
            'present' => ClassParticipants::query()
                ->where('is_attended', ClassParticipants::ATTENDED)
                ->whereIn('class_id', $classIds)
                ->count(),
            'absent' => ClassParticipants::query()
                ->whereIn('class_id', $classIds)
                ->where('is_attended', ClassParticipants::ABSENT)
                ->count()
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchClassesWithArray(): mixed
    {
        $data = $this->classRepo->searchClassesWithArray();
        if (count($data) > 0) {
            $class_val = [];
            foreach ($data as $val) {
                array_push($class_val, [
                    'id' => $val->id,
                    'class_name' => $val->class_name
                ]);
            }
            $data = $class_val;
        }
        return apiResponse($data);
        // return ClassOccurranceDateResource::collection(
        //     $this->classRepo->searchClassesWithArray()
        // );
        // return apiResponse($this->classRepo->searchClassesWithArray());
    }

    /**
     * @param StoreClassRequest $request
     * @return JsonResponse
     */
    public function store(StoreClassRequest $request): JsonResponse
    {
        $courses = $batches = [];
        $zoom_uid = DB::select(
            'select user_id from zoom_users where id = ' .
                $request->zoom_account_id
        );

        $start_time = date('Y-m-d H:i:s', strtotime($request->class_start));
        $durationMin = $request->duration;
        $zoomAcc = $request->zoom_account_id;

        $end_time = date(
            'Y-m-d H:i:s',
            strtotime("+$durationMin minutes", strtotime($start_time))
        );

        $check_data = ClassOccurranceDate::query()
            ->where(function ($query) use ($start_time, $end_time) {
                $query
                    ->whereBetween('class_start', [$start_time, $end_time])
                    ->orWhereBetween('class_end', [$start_time, $end_time]);
            })
            ->whereRelation('classes', 'zoom_account', $zoomAcc)
            ->whereRelation('classes', 'status', Classes::ONN)
            ->count();

        if ($check_data && $check_data > 0) {
            return apiResponse(
                [],
                'This time slot has already been booked with this Zoom ACC, Please select another slot',
                statusCode: 403
            );
        }
        if ($request->data) {
            foreach ($request->data as $val) {
                $courses[] = $val['course_arr'];
                $batches[] = $val['batch_arr'];
            }
        }

        $class = DB::transaction(function () use (
            $request,
            $zoom_uid,
            $courses,
            $batches
        ) {
            if ($request->class_end) {
                $key = 'end_date_time';
                $val = $this->__IsttoUtcZoomTimeFormat(
                    date('Y-m-d H:i:s', strtotime($request->class_end))
                );
            } else {
                $key = 'end_times';
                $val = $request->end_times;
            }

            $meeting = Zoom::meeting()->make([
                'topic' => $request->class_name,
                'type' => $request->class_type,
                'start_time' => date(
                    'Y-m-d H:i:s',
                    strtotime($request->class_start)
                ),
                'duration' => $request->duration,
                'password' => $request->password,
                'timezone' => 'Asia/Calcutta',
                'settings' => [
                    'waiting_room' => true,
                    'host_video' => $request->host_video ? 1 : 0,
                    'mute_upon_entry' => $request->mute_upon_entry ? 1 : 0,
                    'request_permission_to_unmute_participants' => $request->request_permission_to_unmute_participants
                        ? true
                        : false,
                    'auto_recording' => $request->auto_recording ?? null,
                    'approval_type' => 0,
                    'registration_type' => 1
                ]
            ]);
            if ($request->class_type == 8) {
                $recurrence_data = [
                    'type' => $request->reccurence_type,
                    'repeat_interval' => $request->repeat_interval ?? null,
                    'weekly_days' => $request->weekly_days ?? null,
                    'monthly_day' => $request->monthly_day ?? null,
                    'monthly_week' => $request->monthly_week ?? null,
                    'monthly_week_day' => $request->monthly_week_day ?? null,
                    $key => $val
                ];
                $meeting->recurrence()->make($recurrence_data);
            }

            $zoom_meeting_details = Zoom::user()
                ->find($zoom_uid[0]->user_id)
                ->meetings()
                ->save($meeting);
            $zoom_meet_det = $zoom_meeting_details->toArray();
            Log::info($zoom_meet_det);
            $class = $this->classRepo->create([
                'class_name' => $request->class_name,
                'duration' => $request->duration,
                'recommended_reading' => $request->reading,
                'status' => Classes::ONN,
                'zoom_id' => $zoom_meet_det['id'],
                'zoom_uuid' => $zoom_meet_det['uuid'],
                'zoom_start_url' => $zoom_meet_det['start_url'],
                'zoom_join_url' => $zoom_meet_det['join_url'],
                'zoom_password' => $zoom_meet_det['password'],
                'zoom_host_video' => $zoom_meet_det['settings']['host_video']
                    ? 1
                    : 0,
                'zoom_mute_upon_entry' => $zoom_meet_det['settings'][
                    'mute_upon_entry'
                ]
                    ? 1
                    : 0,
                'request_permission_to_unmute_participants' => $zoom_meet_det[
                    'settings'
                ]['request_permission_to_unmute_participants']
                    ? true
                    : false,
                'zoom_auto_recording' =>
                    $zoom_meet_det['settings']['auto_recording'] ?? null,
                'zoom_account' => $request->zoom_account_id,
                'RecurrenceData' =>
                    $request->class_type == 8
                        ? json_encode($recurrence_data)
                        : null,
                'created_by' => auth()->user()->id
            ]);

            if (isset($zoom_meet_det['occurrences'])) {
                foreach ($zoom_meet_det['occurrences'] as $val) {
                    $class_end = date(
                        'Y-m-d H:i:s',
                        strtotime(
                            $this->__toISTFormat($val['start_time']) .
                                ' +' .
                                $val['duration'] .
                                self::MINUTES
                        )
                    );

                    $occurrence = new ClassOccurranceDate();
                    $occurrence->class_id = $class->id;
                    $occurrence->occurrence_id = $val['occurrence_id'];
                    $occurrence->class_start = $this->__toISTFormat(
                        $val['start_time']
                    );
                    $occurrence->class_end = $class_end;
                    $occurrence->uuid = $zoom_meet_det['uuid'];
                    // $occurrence->csat_link = "http://lsap.lawsikho.in/class-csat/".base64_encode($class->id);
                    $occurrence->zoom_sync = 'pending';
                    $occurrence->save();

                    $class_csat_occurrence = ClassOccurranceDate::find(
                        $occurrence->id
                    );
                    $class_csat_occurrence->csat_link =
                        env(
                            'ASSIGNMENT_PORTAL_FRONTEND_URL',
                            'https://assignment-portal-frontend-uat.lawsikho.dev'
                        ) .
                        '/class-csat/' .
                        base64_encode($occurrence->id);
                    $class_csat_occurrence->save();

                    if ($request->data) {
                        foreach ($courses as $key => $course) {
                            foreach ($batches[$key] as $batch) {
                                $students = Enrollment::query()
                                    ->select('student_id')
                                    ->where('course_id', $course)
                                    ->where('batch_id', $batch)
                                    ->where('status', Enrollment::ACTIVE)
                                    ->whereRelation(
                                        'student',
                                        'status',
                                        Student::ACTIVE
                                    )
                                    ->get();
                                foreach ($students->toArray() as $student) {
                                    $participants = new ClassParticipants();
                                    $participants->student_id =
                                        $student['student_id'];
                                    $participants->class_id = $class->id;
                                    $participants->timeMappingId =
                                        $occurrence->id;
                                    $participants->zoom_meetng_id =
                                        $zoom_meet_det['id'];
                                    $participants->classDate = $this->__toISTFormat(
                                        $val['start_time']
                                    );
                                    $participants->zoom_user_id =
                                        $request->zoom_account_id;
                                    $participants->save();
                                }
                            }
                        }
                    }

                    if ($request->package_id) {
                        $students = Enrollment::query()
                            ->select('student_id')
                            ->whereIn('package_id', $request->package_id)
                            ->groupBy('student_id')
                            ->get();
                        foreach ($students->toArray() as $student) {
                            $participants = new ClassParticipants();
                            $participants->student_id = $student['student_id'];
                            // $participants->name = $student['full_name'];
                            // $participants->email = $student['email'];
                            $participants->class_id = $class->id;
                            $participants->timeMappingId = $occurrence->id;
                            $participants->zoom_meetng_id =
                                $zoom_meet_det['id'];
                            $participants->classDate = $this->__toISTFormat(
                                $val['start_time']
                            );
                            $participants->zoom_user_id =
                                $request->zoom_account_id;
                            $participants->save();
                        }
                    }
                }
            } else {
                $class_end = date(
                    'Y-m-d H:i:s',
                    strtotime(
                        $this->__toISTFormat($zoom_meet_det['start_time']) .
                            ' +' .
                            $zoom_meet_det['duration'] .
                            self::MINUTES
                    )
                );

                $occurrence = new ClassOccurranceDate();
                $occurrence->class_id = $class->id;
                $occurrence->class_start = $this->__toISTFormat(
                    $zoom_meet_det['start_time']
                );
                $occurrence->class_end = $class_end;
                $occurrence->uuid = $zoom_meet_det['uuid'];
                // $occurrence->csat_link = "http://lsap.lawsikho.in/class-csat/".base64_encode($class->id);
                $occurrence->zoom_sync = 'pending';
                $occurrence->save();

                $class_csat_occurrence = ClassOccurranceDate::find(
                    $occurrence->id
                );
                $class_csat_occurrence->csat_link =
                    env(
                        'ASSIGNMENT_PORTAL_FRONTEND_URL',
                        'https://assignment-portal-frontend-uat.lawsikho.dev'
                    ) .
                    '/class-csat/' .
                    base64_encode($occurrence->id);
                $class_csat_occurrence->save();

                if ($request->data) {
                    foreach ($courses as $key => $course) {
                        foreach ($batches[$key] as $batch) {
                            $students = Enrollment::query()
                                ->select('student_id')
                                ->where('course_id', $course)
                                ->where('batch_id', $batch)
                                ->where('status', Enrollment::ACTIVE)
                                ->whereRelation(
                                    'student',
                                    'status',
                                    Student::ACTIVE
                                )
                                ->get();
                            foreach ($students->toArray() as $student) {
                                $participants = new ClassParticipants();
                                $participants->student_id =
                                    $student['student_id'];
                                // $participants->name = $student['full_name'];
                                // $participants->email = $student['email'];
                                $participants->class_id = $class->id;
                                $participants->timeMappingId = $occurrence->id;
                                $participants->zoom_meetng_id =
                                    $zoom_meet_det['id'];
                                $participants->classDate = $this->__toISTFormat(
                                    $zoom_meet_det['start_time']
                                );
                                $participants->zoom_user_id =
                                    $request->zoom_account_id;
                                $participants->save();
                            }
                        }
                    }
                }

                if ($request->package_id) {
                    $students = Enrollment::query()
                        ->select('student_id')
                        ->whereIn('package_id', $request->package_id)
                        ->groupBy('student_id')
                        ->get();
                    foreach ($students->toArray() as $student) {
                        $participants = new ClassParticipants();
                        $participants->student_id = $student['student_id'];
                        $participants->class_id = $class->id;
                        $participants->timeMappingId = $occurrence->id;
                        $participants->zoom_meetng_id = $zoom_meet_det['id'];
                        $participants->classDate = $this->__toISTFormat(
                            $zoom_meet_det['start_time']
                        );
                        $participants->zoom_user_id = $request->zoom_account_id;
                        $participants->save();
                    }
                }
            }
            if ($request->data) {
                $courses = collect($courses)
                    ->unique()
                    ->values()
                    ->toArray();
                foreach ($courses as $key => $val) {
                    $course = new ClassCourseMapping();
                    $course->class_id = $class->id;
                    $course->course_id = $val;
                    $course->save();

                    foreach ($batches[$key] as $batch_val) {
                        $batch = new ClassCourseBatch();
                        $batch->class_course_mapping_id = $course->id;
                        $batch->batch_id = $batch_val;
                        $batch->save();
                    }
                }
            }

            if ($request->package_id) {
                foreach (
                    $request->package_id
                    as $package_id_for_class_package_id
                ) {
                    $package = new ClassPackage();
                    $package->class_id = $class->id;
                    $package->package_id = $package_id_for_class_package_id;
                    $package->save();
                }
            }

            foreach ($request->expert_name as $key => $val) {
                $expert = new ClassExpert();
                $expert->class_id = $class->id;
                $expert->expert_name = $val;
                $expert->expert_email = $request->expert_email[$key];
                if (isset($request->expert_linkedin)) {
                    if (isset($request->expert_linkedin[$key])) {
                        $expert->linkedin = $request->expert_linkedin[$key];
                    }
                }
                $expert->save();
            }

            foreach ($request->host_name as $key => $val) {
                $host = new ClassHost();
                $host->class_id = $class->id;
                $host->host_name = $val;
                $host->host_email = $request->host_email[$key];
                if (isset($request->host_linkedin)) {
                    if (isset($request->host_linkedin[$key])) {
                        $host->linkedin = $request->host_linkedin[$key];
                    }
                }
                $host->save();
            }

            foreach ($request->type as $key => $val) {
                $type = new ClassTopicAndType();
                $type->class_id = $class->id;
                $type->type = $val;
                $type->topic = $request->topic[$key];
                $type->save();
            }
            return $class;
        });

        if (isset($class->id)) {
            $hrs = 'Hrs:' . intval($class->duration / 60);
            $mins = 'Min:' . $class->duration % 60;

            $expert_data = $host_data = $typeTopic_data = null;
            $experts = ClassExpert::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($experts as $key => $val) {
                $expert_data['name'][$key] = $val['expert_name'];
                $expert_data['email'][$key] = $val['expert_email'];
                $expert_data['linkedin'][$key] = $val['linkedin'];
            }

            $hosts = ClassHost::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($hosts as $key => $val) {
                $host_data['name'][$key] = $val['host_name'];
                $host_data['email'][$key] = $val['host_email'];
                $host_data['linkedin'][$key] = $val['linkedin'];
            }
            $typeTopics = ClassTopicAndType::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($typeTopics as $key => $val) {
                $typeTopic_data[] = $val['topic'] . '(' . $val['type'] . ')';
            }

            $title = 'New class has been added :' . $class->class_name;
            $mail_content =
                "
                Hello All <br>
                <p>
                    <b>Class Details:</b> <br>
                    Class Name: {$class->class_name} <br>
                    Expert Name: " .
                implode(',', $expert_data['name']) .
                " <br>
                    Host Name: " .
                implode(',', $host_data['name']) .
                " <br>
                    Start Time: " .
                date(self::DATE_FORMAT, strtotime($request->class_start)) .
                " <br>
                    Topic & Type: " .
                implode(',', $typeTopic_data) .
                " <br>
                    Durations: $hrs  $mins <br>
                    LinkedIn: " .
                implode(',', $expert_data['linkedin']) .
                " <br>
                    Reading: {$class->recommended_reading} <br>
                </p>
                <p>
                <b>ZOOM Details:</b> <br>
                    Meeting Id: {$class->zoom_id} <br>
                    Join Link: <a href='{$class->zoom_join_url}'>{$class->zoom_join_url}</a> <br>
                    Join Password: {$class->zoom_password} <br>
                </p>
            ";

            if ($class->id) {
                ClassMailJob::dispatch(
                    $class->id,
                    $host_data,
                    $expert_data,
                    $mail_content,
                    $title,
                    auth()->user()
                );
            } else {
                return apiResponse([], self::NO_RECORD_FOUND);
            }
        }

        // $result->student->notify(new ClassCreated()); // this notification will be for the students.
        auth()
            ->user()
            ?->notify(new ClassCreated($class->class_name, auth()->user()));

        return apiResponse(
            $class,
            'Class created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateClassRequest $request
     * @param Classes $class
     * @return mixed
     * @throws Throwable
     */
    public function update(UpdateClassRequest $request, Classes $class): mixed
    {
        $batch_ids = null;
        $courses = $class->classCourse()->get();
        $package = $class->classPackage()->get();

        if (!empty($courses->toArray())) {
            foreach ($courses as $key => $course) {
                $batch_ids[$key] = ClassCourseBatch::query()
                    ->select('batch_id')
                    ->where('class_course_mapping_id', $course['id'])
                    ->get()
                    ->toArray();
            }
        }

        $start_time = date('Y-m-d H:i:s', strtotime($request->class_start));
        $durationMin = $request->duration;

        $end_time = date(
            'Y-m-d H:i:s',
            strtotime("+$durationMin minutes", strtotime($start_time))
        );

        $check_data = ClassOccurranceDate::query()
            ->where(function ($query) use ($start_time, $end_time) {
                $query
                    ->whereBetween('class_start', [$start_time, $end_time])
                    ->orWhereBetween('class_end', [$start_time, $end_time]);
            })
            ->where('class_id', '!=', $class->id)
            ->whereRelation('classes', 'zoom_account', $class->zoom_account)
            ->whereRelation('classes', 'status', Classes::ONN)
            ->count();

        if ($check_data && $check_data > 0) {
            return apiResponse(
                [],
                'This time slot has already been booked with this Zoom ACC, Please select another slot',
                statusCode: 403
            );
        }

        $classes = DB::transaction(function () use (
            $class,
            $request,
            $courses,
            $batch_ids,
            $package
        ) {
            $meeting = Zoom::meeting()->find($class->zoom_id);

            if ($request->class_end) {
                $key = 'end_date_time';
                $val = $this->__IsttoUtcZoomTimeFormat(
                    date('Y-m-d H:i:s', strtotime($request->class_end))
                );
            } else {
                $key = 'end_times';
                $val = $request->end_times;
            }
            if ($request->class_type == 8) {
                $recurrence_data = [
                    'type' => $request->reccurence_type,
                    'repeat_interval' => $request->repeat_interval ?? null,
                    'weekly_days' => $request->weekly_days ?? null,
                    'monthly_day' => $request->monthly_day ?? null,
                    'monthly_week' => $request->monthly_week ?? null,
                    'monthly_week_day' => $request->monthly_week_day ?? null,
                    $key => $val
                ];
                $meeting->recurrence()->make($recurrence_data);
            }

            $meeting->settings()->make([
                'waiting_room' => true,
                'host_video' => $request->host_video ? 1 : 0,
                'mute_upon_entry' => $request->mute_upon_entry ? 1 : 0,
                'request_permission_to_unmute_participants' => $request->request_permission_to_unmute_participants
                    ? true
                    : false,
                'auto_recording' => $request->auto_recording ?? null,
                'approval_type' => 0,
                'registration_type' => 1
            ]);
            $update_class = $meeting->update([
                'topic' => $request->class_name,
                'type' => $request->class_type,
                'start_time' => date(
                    'Y-m-d H:i:s',
                    strtotime($request->class_start)
                ),
                'duration' => $request->duration,
                'password' => $request->password,
                'timezone' => 'Asia/Calcutta'
            ]);
            $update_class = $update_class->toArray();
            $updateClassArr = [
                'class_name' => $request->class_name,
                'duration' => $request->duration,
                'recommended_reading' => $request->reading,
                'status' => Classes::ONN,
                'zoom_id' => $update_class['id'],
                'zoom_uuid' => $update_class['uuid'],
                'zoom_start_url' => $update_class['start_url'],
                'zoom_join_url' => $update_class['join_url'],
                'zoom_password' => $update_class['password'],
                'zoom_host_video' => $request['host_video'] ? 1 : 0,
                'zoom_mute_upon_entry' => $request['mute_upon_entry'] ? 1 : 0,
                'request_permission_to_unmute_participants' => $request[
                    'request_permission_to_unmute_participants'
                ]
                    ? true
                    : false,
                'zoom_auto_recording' => $request['auto_recording'] ?? 'none',
                'RecurrenceData' =>
                    $request->class_type == 8
                        ? json_encode($recurrence_data)
                        : null,
                'updated_by' => auth()->user()->id
            ];

            $occurrenceData = $class->classOccurranceDate()->first();
            if (
                date('Y-m-d H:i:s', strtotime($request->class_start)) !=
                $occurrenceData['class_start']
            ) {
                $updateClassArr['schedule_changed'] = 1;
            }

            $edited_class = $this->classRepo->update(
                $class->id,
                $updateClassArr
            );
            $meeting = Zoom::meeting()->find($class->zoom_id);

            $meeting = $meeting->toArray();

            ClassOccurranceDate::where('class_id', $class->id)->delete();
            ClassParticipants::where('class_id', $class->id)->delete();
            if (isset($meeting['occurrences'])) {
                foreach ($meeting['occurrences'] as $val) {
                    $class_end = date(
                        'Y-m-d H:i:s',
                        strtotime(
                            $this->__toISTFormat($val['start_time']) .
                                ' +' .
                                $val['duration'] .
                                self::MINUTES
                        )
                    );

                    $occurrence = new ClassOccurranceDate();
                    $occurrence->class_id = $class->id;
                    $occurrence->occurrence_id = $val['occurrence_id'];
                    $occurrence->class_start = $this->__toISTFormat(
                        $val['start_time']
                    );
                    $occurrence->class_end = $class_end;
                    $occurrence->uuid = $update_class['uuid'];
                    //   $occurrence->csat_link = "http://lsap.lawsikho.in/class-csat/".base64_encode($class->id);
                    $occurrence->zoom_sync = 'pending';
                    $occurrence->save();

                    $class_csat_occurrence = ClassOccurranceDate::find(
                        $occurrence->id
                    );
                    $class_csat_occurrence->csat_link =
                        env(
                            'ASSIGNMENT_PORTAL_FRONTEND_URL',
                            'https://assignment-portal-frontend-uat.lawsikho.dev'
                        ) .
                        '/class-csat/' .
                        base64_encode($occurrence->id);
                    $class_csat_occurrence->save();

                    if (!empty($courses->toArray())) {
                        foreach ($courses as $key => $course) {
                            foreach ($batch_ids[$key] as $batch) {
                                $students = Enrollment::query()
                                    ->select('student_id')
                                    ->where('course_id', $course['course_id'])
                                    ->where('batch_id', $batch)
                                    ->where('status', Enrollment::ACTIVE)
                                    ->whereRelation(
                                        'student',
                                        'status',
                                        Student::ACTIVE
                                    )
                                    ->get();
                                foreach ($students->toArray() as $student) {
                                    $participants = new ClassParticipants();
                                    $participants->student_id =
                                        $student['student_id'];
                                    // $participants->name = $student['full_name'];
                                    // $participants->email = $student['email'];
                                    $participants->zoom_user_id =
                                        $class->zoom_account;
                                    $participants->class_id = $class->id;
                                    $participants->timeMappingId =
                                        $occurrence->id;
                                    $participants->zoom_meetng_id =
                                        $update_class['id'];
                                    $participants->classDate = $this->__toISTFormat(
                                        $val['start_time']
                                    );
                                    $participants->zoom_user_id =
                                        $class->zoom_account;
                                    $participants->save();
                                }
                            }
                        }
                    }

                    if (!empty($package->toArray())) {
                        foreach ($package->toArray() as $package_val) {
                            $students = Enrollment::query()
                                ->where(
                                    'package_id',
                                    $package_val['package_id']
                                )
                                ->get();
                            foreach ($students->toArray() as $student) {
                                $participants = new ClassParticipants();
                                $participants->student_id =
                                    $student['student_id'];
                                // $participants->name = $student['full_name'];
                                // $participants->email = $student['email'];
                                $participants->zoom_user_id =
                                    $class->zoom_account;
                                $participants->class_id = $class->id;
                                $participants->timeMappingId = $occurrence->id;
                                $participants->zoom_meetng_id =
                                    $update_class['id'];
                                $participants->classDate = $this->__toISTFormat(
                                    $val['start_time']
                                );
                                $participants->zoom_user_id =
                                    $class->zoom_account;
                                $participants->save();
                            }
                        }
                    }
                }
            } else {
                $class_end = date(
                    'Y-m-d H:i:s',
                    strtotime(
                        $this->__toISTFormat($update_class['start_time']) .
                            ' +' .
                            $update_class['duration'] .
                            self::MINUTES
                    )
                );

                $occurrence = new ClassOccurranceDate();
                $occurrence->class_id = $class->id;
                $occurrence->class_start = $this->__toISTFormat(
                    $update_class['start_time']
                );
                $occurrence->class_end = $class_end;
                $occurrence->uuid = $update_class['uuid'];
                //   $occurrence->csat_link = "http://lsap.lawsikho.in/class-csat/".base64_encode($class->id);
                $occurrence->zoom_sync = 'pending';
                $occurrence->save();

                $class_csat_occurrence = ClassOccurranceDate::find(
                    $occurrence->id
                );
                $class_csat_occurrence->csat_link =
                    env(
                        'ASSIGNMENT_PORTAL_FRONTEND_URL',
                        'https://assignment-portal-frontend-uat.lawsikho.dev'
                    ) .
                    '/class-csat/' .
                    base64_encode($occurrence->id);
                $class_csat_occurrence->save();

                if (!empty($courses->toArray())) {
                    foreach ($courses as $key => $course) {
                        foreach ($batch_ids[$key] as $batch) {
                            $students = Enrollment::query()
                                ->where('course_id', $course['course_id'])
                                ->where('batch_id', $batch)
                                ->where('status', Enrollment::ACTIVE)
                                ->whereRelation(
                                    'student',
                                    'status',
                                    Student::ACTIVE
                                )
                                ->get();
                            foreach ($students->toArray() as $student) {
                                $participants = new ClassParticipants();
                                $participants->student_id =
                                    $student['student_id'];
                                // $participants->name = $student['full_name'];
                                // $participants->email = $student['email'];
                                $participants->zoom_user_id =
                                    $class->zoom_account;
                                $participants->class_id = $class->id;
                                $participants->timeMappingId = $occurrence->id;
                                $participants->zoom_meetng_id =
                                    $update_class['id'];
                                $participants->classDate = $this->__toISTFormat(
                                    $update_class['start_time']
                                );
                                $participants->zoom_user_id =
                                    $class->zoom_account;
                                $participants->save();
                            }
                        }
                    }
                }

                if (!empty($package->toArray())) {
                    foreach ($package->toArray() as $val) {
                        $students = Enrollment::query()
                            ->where('package_id', $val['package_id'])
                            ->get();
                        foreach ($students->toArray() as $student) {
                            $participants = new ClassParticipants();
                            $participants->student_id = $student['student_id'];
                            // $participants->name = $student['full_name'];
                            // $participants->email = $student['email'];
                            $participants->zoom_user_id = $class->zoom_account;
                            $participants->class_id = $class->id;
                            $participants->timeMappingId = $occurrence->id;
                            $participants->zoom_meetng_id = $update_class['id'];
                            $participants->classDate = $this->__toISTFormat(
                                $update_class['start_time']
                            );
                            $participants->zoom_user_id = $class->zoom_account;
                            $participants->save();
                        }
                    }
                }
            }

            ClassExpert::where('class_id', $class->id)->delete();
            foreach ($request->expert_name as $key => $val) {
                $expert = new ClassExpert();
                $expert->class_id = $class->id;
                $expert->expert_name = $val;
                $expert->expert_email = $request->expert_email[$key];
                if (isset($request->expert_linkedin)) {
                    if ($request->expert_linkedin[$key]) {
                        $expert->linkedin = $request->expert_linkedin[$key];
                    }
                }
                $expert->save();
            }
            ClassHost::where('class_id', $class->id)->delete();
            foreach ($request->host_name as $key => $val) {
                $host = new ClassHost();
                $host->class_id = $class->id;
                $host->host_name = $val;
                $host->host_email = $request->host_email[$key];
                if (isset($request->host_linkedin)) {
                    if ($request->host_linkedin[$key]) {
                        $host->linkedin = $request->host_linkedin[$key];
                    }
                }
                $host->save();
            }
            ClassTopicAndType::where('class_id', $class->id)->delete();
            foreach ($request->type as $key => $val) {
                $type = new ClassTopicAndType();
                $type->class_id = $class->id;
                $type->type = $val;
                $type->topic = $request->topic[$key];
                $type->save();
            }
            return $edited_class;
        });

        if ($classes) {
            $new_class = Classes::find($class->id);

            $hrs = 'Hrs:' . intval($new_class['duration'] / 60);
            $mins = 'Min:' . $new_class['duration'] % 60;

            $expert_data = $host_data = $typeTopic_data = null;
            $experts = ClassExpert::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($experts as $key => $val) {
                $expert_data['name'][$key] = $val['expert_name'];
                $expert_data['email'][$key] = $val['expert_email'];
                $expert_data['linkedin'][$key] = $val['linkedin'];
            }

            $hosts = ClassHost::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($hosts as $key => $val) {
                $host_data['name'][$key] = $val['host_name'];
                $host_data['email'][$key] = $val['host_email'];
                $host_data['linkedin'][$key] = $val['linkedin'];
            }
            $typeTopics = ClassTopicAndType::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($typeTopics as $key => $val) {
                $typeTopic_data[] = $val['topic'] . '(' . $val['type'] . ')';
            }

            $startDate = $class->classOccurranceDate->first();
            $title = 'Updated class information :' . $new_class['class_name'];
            $mail_content =
                "
                Hello All <br>
                <p>
                    <b>Class Details:</b> <br>
                    Class Name: {$new_class['class_name']} <br>
                    Expert Name: " .
                implode(',', $expert_data['name']) .
                " <br>
                    Host Name: " .
                implode(',', $host_data['name']) .
                " <br>
                    Start Time: " .
                date(self::DATE_FORMAT, strtotime($startDate['class_start'])) .
                " <br>
                    Topic & Type: " .
                implode(',', $typeTopic_data) .
                " <br>
                    Durations: $hrs  $mins <br>
                    LinkedIn: " .
                implode(',', $expert_data['linkedin']) .
                " <br>
                    Reading: {$new_class['recommended_reading']} <br>
                </p>
                <p>
                <b>ZOOM Details:</b> <br>
                    Meeting Id: {$new_class['zoom_id']} <br>
                    Join Link: <a href='{$new_class['zoom_join_url']}'>{$new_class['zoom_join_url']}</a> <br>
                    Join Password: {$new_class['zoom_password']} <br>
                </p>
            ";

            if ($class->id) {
                ClassMailJob::dispatch(
                    $class->id,
                    $host_data,
                    $expert_data,
                    $mail_content,
                    $title,
                    auth()->user()
                );
            } else {
                return apiResponse([], self::NO_RECORD_FOUND);
            }
        }

        auth()
            ->user()
            ?->notify(
                new ClassUpdated($new_class['class_name'], auth()->user())
            );

        return apiResponse($classes, 'Class updated successfully');
    }

    /**
     * @param Classes $class
     * @return  mixed
     */
    public function show(Classes $class)
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        if (request('date')) {
            $occurrenceData = ClassOccurranceDate::query()
                ->where('class_id', $class->id)
                ->where(
                    'class_start',
                    date('Y-m-d H:i:s', strtotime(request('date')))
                )
                ->whereRelation('classes', 'status', Classes::ONN)
                ->first('id');
            if ($occurrenceData) {
                return ClassParticipantsResource::collection(
                    $this->classRepo->allClassDetailsWithSearch(
                        $class->id,
                        date('Y-m-d H:i:s', strtotime(request('date'))),
                        count: $rows
                    )
                )->additional([
                    'meta' => [
                        'class_details' => ClassResource::make($class),
                        'attended' => ClassParticipants::query()
                            ->where('class_id', $class->id)
                            ->where(
                                'classDate',
                                date('Y-m-d H:i:s', strtotime(request('date')))
                            )
                            ->where('is_attended', ClassParticipants::ATTENDED)
                            ->whereRelation('classes', 'status', Classes::ONN)
                            ->count(),
                        'absent' => ClassParticipants::query()
                            ->where('class_id', $class->id)
                            ->where(
                                'classDate',
                                date('Y-m-d H:i:s', strtotime(request('date')))
                            )
                            ->where('is_attended', ClassParticipants::ABSENT)
                            ->whereRelation('classes', 'status', Classes::ONN)
                            ->count(),
                        'pending' => ClassParticipants::query()
                            ->where('class_id', $class->id)
                            ->where(
                                'classDate',
                                date('Y-m-d H:i:s', strtotime(request('date')))
                            )
                            ->where('is_attended', ClassParticipants::PENDING)
                            ->whereRelation('classes', 'status', Classes::ONN)
                            ->count(),
                        'range' => $this->calculateRangeForCursorForShowMethod(
                            $rows,
                            $class->id,
                            date('Y-m-d H:i:s', strtotime(request('date')))
                        )
                    ]
                ]);
            }
            return apiResponse([], 'Something went Wrong', 500);
        }

        $occurrenceData = $class
            ->classOccurranceDate()
            ->get()
            ->toArray();

        return ClassParticipantsResource::collection(
            $this->classRepo->allClassDetailsWithSearch(
                $class->id,
                $occurrenceData[0]['class_start'],
                ['*'],
                [],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->classRepo->allClassDetailsWithSearchTotal(
                    $class->id,
                    $occurrenceData[0]['class_start']
                ),
                'class_details' => ClassResource::make($class),
                'attended' => ClassParticipants::query()
                    ->where('class_id', $class->id)
                    ->where('classDate', $occurrenceData[0]['class_start'])
                    ->where('is_attended', ClassParticipants::ATTENDED)
                    ->whereRelation('classes', 'status', Classes::ONN)
                    ->count(),
                'absent' => ClassParticipants::query()
                    ->where('class_id', $class->id)
                    ->where('classDate', $occurrenceData[0]['class_start'])
                    ->where('is_attended', ClassParticipants::ABSENT)
                    ->whereRelation('classes', 'status', Classes::ONN)
                    ->count(),
                'pending' => ClassParticipants::query()
                    ->where('class_id', $class->id)
                    ->where('classDate', $occurrenceData[0]['class_start'])
                    ->where('is_attended', ClassParticipants::PENDING)
                    ->whereRelation('classes', 'status', Classes::ONN)
                    ->count(),
                'range' => $this->calculateRangeForCursorForShowMethod(
                    $rows,
                    $class->id,
                    $occurrenceData[0]['class_start']
                )
            ]
        ]);
    }

    /**
     * @param Classes $class
     * @return mixed
     */
    public function destroy(Classes $class): mixed
    {
        $meeting = Zoom::meeting()->find($class->zoom_id);
        $meeting->delete();

        $data = $this->classRepo->update($class->id, [
            'status' => Classes::OF
        ]);
        if ($data) {
            $expert_data = $host_data = $typeTopic_data = null;
            $experts = ClassExpert::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($experts as $key => $val) {
                $expert_data['name'][$key] = $val['expert_name'];
                $expert_data['email'][$key] = $val['expert_email'];
                $expert_data['linkedin'][$key] = $val['linkedin'];
            }

            $hosts = ClassHost::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($hosts as $key => $val) {
                $host_data['name'][$key] = $val['host_name'];
                $host_data['email'][$key] = $val['host_email'];
                $host_data['linkedin'][$key] = $val['linkedin'];
            }
            $typeTopics = ClassTopicAndType::query()
                ->where('class_id', $class->id)
                ->get();
            foreach ($typeTopics as $key => $val) {
                $typeTopic_data[] = $val['topic'] . '(' . $val['type'] . ')';
            }

            $startDate = $class->classOccurranceDate->first();
            $title = 'Class Has Been Cancelled:' . $class->class_name;
            $mail_content =
                "Dear Student ,<br><br>
                        We regret to inform you that your class has been cancelled due to unforeseen circumstances.<br><br>
                        <p>
                        Details of the cancelled session:  <br>
                        <br><br>
                            Class Name: {$class->class_name} <br>
                            Expert: " .
                implode(',', $expert_data['name']) .
                " <br>
                            Host: " .
                implode(',', $host_data['name']) .
                " <br>
                            Time of Session: " .
                date(self::DATE_FORMAT, strtotime($startDate['class_start'])) .
                " <br>
                            Topic & Type: " .
                implode(',', $typeTopic_data) .
                " <br>
                        </p><br><br>
                        <p>
                        Please see the class schedule for the date of your next class. A notification with details will be sent before the scheduled day of the class.
                        </p>
                    ";

            if ($class->id) {
                ClassMailJob::dispatch(
                    $class->id,
                    $host_data,
                    $expert_data,
                    $mail_content,
                    $title,
                    auth()->user()
                );
            } else {
                return apiResponse([], self::NO_RECORD_FOUND);
            }
            // keeping log
            $user = auth()->user();
            $class = Classes::findOrFail($class->id);
            activity()
                ->on($class)
                ->by($user)
                ->withProperties([
                    'class_id' => $class->id,
                    'canceled_by' => $user->id
                ])
                ->event('Class Canceled')
                ->log('Class Canceled');
            return apiResponse($data, 'Class deleted successfully');
        }
        return apiResponse([], 'Some error occurred!!', 500);
    }
}
