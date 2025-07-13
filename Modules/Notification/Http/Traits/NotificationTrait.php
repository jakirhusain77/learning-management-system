<?php

namespace Modules\Notification\Http\Traits;

use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Http\Requests\StoreNotificationRequest;
use Modules\Notification\Http\Resources\CategoryResource;
use Modules\Notification\Http\Resources\CommentResource;
use Modules\Notification\Jobs\CreateNotificationComment;
use Modules\Notification\Jobs\CreateNotificationForAll;
use Modules\Notification\Jobs\CreateNotificationForSpecificStudents;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Resources\StudentIndexResource;
use Carbon\Carbon;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\PackageNotification;
use Modules\Webhook\Events\WebhookTriggered;

trait NotificationTrait
{
    private NotificationRepositoryInterface $notificationRepo;

    public function __construct(
        NotificationRepositoryInterface $notificationRepo
    ) {
        $this->notificationRepo = $notificationRepo;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->notificationRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->notificationRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->notificationRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    public function create_notification_for_specific_range(
        StoreNotificationRequest $request
    ): JsonResponse {
        // Check if scheduled time is 'now'
        $notification = new Notification();
        $notification->title = $request->title;
        $notification->content = $request->content;
        $notification->category_id = $request->category_id;
        $notification->created_by = auth()->user()->id;
        $notification->request_data = json_encode($request->all());
        if ($request->radio == 'now') {
           // $notification->sent_at = now();
            $notification->scheduled_time = now();
        } else {
          //  $notification->sent_at = now();
            $notification->scheduled_time = date(
                'Y-m-d H:i:s',
                strtotime($request->scheduled_time)
            );
        }
        $notification->save();

        $notification_id = $notification->id;


        $notification_tag = new NotificationTag();
        $notification_tag->notification_id = $notification_id;
        $notification_tag->tag_id = $request->tag_id;
        $notification_tag->save();

        // table => 'channel_notification'
        $notification_channel = new ChannelNotification();
        $notification_channel->notification_id = $notification_id;
        $notification_channel->channel_id =
            $request->channel_id;
        $notification_channel->save();

        if (isset($request->course_id)) {
            foreach ($request->course_id as $course) {
                $course_notification = new CourseNotification();
                $course_notification->notification_id = $notification_id;
                $course_notification->course_id = $course;
                $course_notification->save();
            }
        }

        if (isset($request->batch_id)) {
            foreach ($request->batch_id as $batch) {
                // table => 'batch_notification'
                $batch_notification = new BatchNotification();
                $batch_notification->notification_id = $notification_id;
                $batch_notification->batch_id = $batch;
                $batch_notification->save();
            }
        }

        if (isset($request->package_id)) {
            foreach ($request->package_id as $package) {
                // table => 'package_notification'
                $package_notification = new PackageNotification();
                $package_notification->notification_id = $notification_id;
                $package_notification->package_id = $package;
                $package_notification->save();
            }
        }

        return apiResponse([], 'Notification Created');
    }

    public function changeNotificationStatus($id){
        $notification = Notification::find($id);
        $notification->delete();
        // $notification->save();
        return apiResponse([], 'Notification Deleted');
    }

    /**
     * @param StoreNotificationRequest $request
     * @return JsonResponse
     */

        public function create_notification_for_all(
        StoreNotificationRequest $request
    ): JsonResponse {
     // Check if scheduled time is 'now'
        $notification = new Notification();
        $notification->title = $request->title;
        $notification->content = $request->content;
        $notification->category_id = $request->category_id;
        $notification->created_by = auth()->user()->id;
        $notification->request_data = json_encode($request->all());
        if ($request->radio == 'now') {
            // $notification->sent_at = now();
            $notification->scheduled_time = now();
        } else {
        //  $notification->sent_at = now();
            $notification->scheduled_time = date(
                'Y-m-d H:i:s',
                strtotime($request->scheduled_time)
            );
        }
        $notification->save();

        $notification_id = $notification->id;


        $notification_tag = new NotificationTag();
        $notification_tag->notification_id = $notification_id;
        $notification_tag->tag_id = $request->tag_id;
        $notification_tag->save();

        // table => 'channel_notification'
        $notification_channel = new ChannelNotification();
        $notification_channel->notification_id = $notification_id;
        $notification_channel->channel_id =
            $request->channel_id;
        $notification_channel->save();

        if (isset($request->course_id)) {
            foreach ($request->course_id as $course) {
                $course_notification = new CourseNotification();
                $course_notification->notification_id = $notification_id;
                $course_notification->course_id = $course;
                $course_notification->save();
            }
        }

        if (isset($request->batch_id)) {
            foreach ($request->batch_id as $batch) {
                // table => 'batch_notification'
                $batch_notification = new BatchNotification();
                $batch_notification->notification_id = $notification_id;
                $batch_notification->batch_id = $batch;
                $batch_notification->save();
            }
        }

        if (isset($request->package_id)) {
            foreach ($request->package_id as $package) {
                // table => 'package_notification'
                $package_notification = new PackageNotification();
                $package_notification->notification_id = $notification_id;
                $package_notification->package_id = $package;
                $package_notification->save();
            }
        }

     return apiResponse([], 'Notification Created');
    }




    // public function update(
    //     StoreNotificationRequest $request,
    //     Notification $notification
    // ): JsonResponse {
    //     // return $notification;
    //     DB::transaction(function () use ($request, $notification) {
    //         $notification->title = $request->title;
    //         $notification->content = $request->content;
    //         $notification->category_id = $request->category_id;
    //         $notification->updated_by = auth()->user()->id;
    //         if ($request->radio == 'now') {
    //             $notification->sent_at = now();
    //             $notification->scheduled_time = now();
    //         } else {
    //             $notification->scheduled_time = $request->scheduled_time;
    //         }
    //         $notification->save();

    //         $nt_id = NotificationTag::where(
    //             'notification_id',
    //             $notification->id
    //         )->first('id');
    //         // table => 'notification_tag'
    //         $notification_tag = NotificationTag::find($nt_id->id);
    //         $notification_tag->notification_id = $notification->id;
    //         $notification_tag->tag_id = $request->tag_id;
    //         $notification_tag->save();

    //         $cn_id = ChannelNotification::where(
    //             'notification_id',
    //             $notification->id
    //         )->first('id');
    //         // table => 'channel_notification'
    //         $notification_channel = ChannelNotification::find($cn_id->id);
    //         $notification_channel->notification_id = $notification->id;
    //         $notification_channel->channel_id = $request->channel_id;
    //         $notification_channel->save();
    //     });

    //     return apiResponse([], 'Notification Updated');
    // }

    public function comments_get($notification_id, $parent_id = null)
    {
        $comment = CommentResource::collection(
            $this->notificationRepo->comment_get($notification_id, $parent_id)
        );
        $notification = Notification::where('id', $notification_id)->first();
        $final_result = [];
        if ($notification) {
            array_push($final_result, [
                'id' => $notification->id,
                'title' => $notification->title,
                'content' => $notification->content,
                'category_id' => $notification->category_id,
                'scheduled_time' => $notification->scheduled_time,
                'sent_at' => $notification->sent_at,
                'new_comments' => $notification->new_comments,
                'created_by' => $notification->created_by,
                'updated_by' => $notification->updated_by,
                'comments' => $comment
            ]);
        }
        return $final_result;
    }

    public function getSubComments($notification_id, $parent_id = null)
    {
        $data = CommentResource::collection(
            $this->notificationRepo->comment_get($notification_id, $parent_id)
        );

        $res = $data;

        if (count($data) <= 0) {
            $res = [];
        }
        return $res;
    }

    public function comments_post(Request $request, $notification_id)
    {
        $data = $request->validate([
            'comment' => 'required|string',
            'parent_id' => 'nullable|integer'
        ]);

        $parent = $request->parent_id ?: null;

        NotificationComment::query()->create([
            'notification_id' => $notification_id,
            'parent_id' => $parent,
            'comment' => $data['comment'],
            'created_by' => auth()->user()->id,
            'user_type' => NotificationComment::USER_TYPE_1
        ]);

        CreateNotificationComment::dispatch(
            $notification_id,
            $data,
            $parent,
            auth()->user()
        );

        return apiResponse([], 'Comment Created');
    }

    /**
     * @param DeactivateMultipleRequest $request
     * @return JsonResponse
     */
    public function delete_comment(Request $request): JsonResponse
    {
        $notification_comment = NotificationComment::findOrFail(
            $request->comment_id
        );
        $user = auth()->user();
        activity()
            ->on($notification_comment)
            ->by($user)
            ->withProperties([
                'comment_id' => $notification_comment->id,
                'notification_id' => $notification_comment->notification_id,
                'comment' => $notification_comment->comment,
                'created_by' => $notification_comment->created_by,
                'user_type' => $notification_comment->user_type
            ])
            ->event('Notification Comment Deleted')
            ->log('Notification Comment Deleted');
        NotificationComment::find($request->comment_id)->delete();
        NotificationComment::where('parent_id', $request->comment_id)->delete();
        return apiResponse([], 'Comment deleted successfully');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search_category(): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            $this->notificationRepo->searchCategories()
        )->additional([
            'meta' => [
                'total' => $this->notificationRepo->searchCategoriesCount()
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function tags(): JsonResponse
    {
        $data = $this->notificationRepo->searchTags();
        if (!is_null(request('except'))) {
            $rejected = $data->reject(function ($item) {
                return $item['id'] == request('except');
            });
            return apiResponse($rejected->values()->all());
        }
        return apiResponse($data);
    }

    /**
     * @return JsonResponse
     */
    public function searchCategoriesWithArray(): JsonResponse
    {
        return apiResponse(
            $this->notificationRepo->searchCategoriesWithArray()
        );
    }

    public function students(): AnonymousResourceCollection
    {
        $data = Student::query()
            ->where('status', Student::ACTIVE)
            ->courseBatchAndPackageFilterForNotifications(request()->all())
            ->searchForListing(request()->all())
            ->with([
                'enrollments' => function ($query) {
                    $query->select([
                        'id',
                        'status',
                        'bootcamp_name',
                        'enrollment_code_created_at',
                        'bootcamp_id',
                        'student_id',
                        'batch_id',
                        'course_id',
                        'package_id',
                        'created_by'
                    ]);
                },
                'enrollments.batch',
                'enrollments.course',
                'enrollments.package.courses',
                'enrollments.creator' => function ($query) {
                    $query->select([
                        'id',
                        'first_name',
                        'full_name',
                        'last_name'
                    ]);
                },
                'enrollments.batchAssigner' => function ($query) {
                    $query->select([
                        'id',
                        'first_name',
                        'full_name',
                        'last_name'
                    ]);
                },
                'tags',
                'tags.creator' => function ($query) {
                    $query->select(['id', 'last_name', 'first_name']);
                },
                'tags.updater' => function ($query) {
                    $query->select(['id', 'last_name', 'first_name']);
                },
                'countryRelation'
            ])
            ->select([
                'full_name',
                'status',
                'email',
                'phone',
                'id',
                'reg_code',
                'country_id',
            ])
            ->paginate((int) request('rows', 15), pageName: 'cursor');

        return StudentIndexResource::collection($data)->additional([
            'meta' => [
                'range' => rangeForPagination($data)
            ]
        ]);
    }

    public function triggerCreateNotificationEvent($request,$event)
    {
        // dd($packageCourses);
        // $enrollmentStatus = 
        // dd($packageName);
        // dd($request->query('title'));
        $studentId = implode($request->query('student_id'));
        $student = Student::where('id',$studentId)->get();
        $studentName = implode(($student->pluck('full_name')->toArray()));
        event(new WebhookTriggered($event, [
            'actionType' => $event,
            'actionDescription' => "Notification Send to " . $studentName,
            'student' => $student->first(),
            'enrollmentId' => ' ',
            'timestamp' => now(),
        ]));
    }
}
