<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationUser;
use Modules\Student\Entities\Student;
use Modules\StudentFrontendEnrollment\Http\Requests\StoreStudentNotificationCommentRequest;
use Modules\StudentFrontendEnrollment\Http\Resources\StudentNotificationResource;
use Modules\StudentFrontendEnrollment\Http\Traits\NotificationTrait;

class NotificationController extends Controller
{
    use NotificationTrait;

    /**
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $query = auth('student')
            ->user()
            ?->notification_user()
            ->orderByDesc('created_at')
            ->when(
                !is_null(request('tag')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query->whereHas(
                        'notification',
                        fn(Builder $builder) => $builder->whereHas(
                            'tags',
                            fn(Builder $builder) => $builder->whereHas(
                                'notificationTag',
                                fn(Builder $builder) => $builder->whereIn(
                                    'title',
                                    request('tag')
                                )
                            )
                        )
                    );
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query->whereRelation(
                        'notification',
                        'title',
                        'LIKE',
                        '%' . request('search') . '%'
                    );
                })
            )
            ->with([
                'notification' => function ($query) {
                    $query
                        ->select([
                            'id',
                            'title',
                            'content',
                            'category_id',
                            'created_by',
                            'sent_at',
                            'new_comments'
                        ])
                        ->withCount(['comment'])
                        ->with([
                            'category' => function ($builder) {
                                $builder->select(['id', 'title']);
                            },
                            'tags' => function ($builder) {
                                $builder->select([
                                    'id',
                                    'notification_id',
                                    'tag_id'
                                ]);
                            },
                            'tags.notificationTag' => function ($builder) {
                                $builder->select(['id', 'title']);
                            },
                            'creator' => function ($builder) {
                                $builder->select(['id', 'first_name']);
                            }
                        ]);
                }
            ]);

        return response()->json([
            'status' => 'success',
            'data' => StudentNotificationResource::collection(
                $query->paginate($rows)
            )
                ->response()
                ->getData()->data,
            'meta' => [
                'total' => $query->toBase()->getCountForPagination(),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $rows
            ]
        ]);
    }

    /**
     * @param NotificationUser $notificationUser
     * @return JsonResponse
     */
    public function show(NotificationUser $notificationUser): JsonResponse
    {
        if ($notificationUser->user_id !== auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }
        $notificationUser->update(['read_at' => now()]);
        if (request('commentRequired') === 'Y') {
            $notificationUser->load([
                'notification' => function ($query) {
                    $query
                        ->select([
                            'id',
                            'title',
                            'content',
                            'category_id',
                            'created_by',
                            'sent_at',
                            'new_comments'
                        ])
                        ->withCount(['comment'])
                        ->with([
                            'comment' => function ($builder) {
                                $builder
                                    ->whereNull('parent_id')
                                    ->select([
                                        'id',
                                        'comment',
                                        'created_at',
                                        'created_by',
                                        'user_type',
                                        'notification_id',
                                        'parent_id'
                                    ])
                                    ->withCount(['children'])
                                    ->with([
                                        'children' => fn($builder) => $builder
                                            ->select([
                                                'id',
                                                'comment',
                                                'created_at',
                                                'created_by',
                                                'user_type',
                                                'parent_id'
                                            ])
                                            ->with([
                                                'user' => fn(
                                                    $builder
                                                ) => $builder->select([
                                                    'id',
                                                    'first_name'
                                                ])
                                            ]),
                                        'user' => fn(
                                            $builder
                                        ) => $builder->select([
                                            'id',
                                            'first_name'
                                        ])
                                    ]);
                            },
                            'category' => function ($builder) {
                                $builder->select(['id', 'title']);
                            },
                            'tags' => function ($builder) {
                                $builder->select([
                                    'id',
                                    'notification_id',
                                    'tag_id'
                                ]);
                            },
                            'tags.notificationTag' => function ($builder) {
                                $builder->select(['id', 'title']);
                            },
                            'creator' => function ($builder) {
                                $builder->select(['id', 'first_name']);
                            }
                        ]);
                }
            ]);
            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $notificationUser->id,
                    'title' => $notificationUser->notification->title,
                    'category' =>
                        $notificationUser->notification->category->title,
                    'tag' => $notificationUser->notification->tags->first()
                        ?->notificationTag?->title,
                    'description' => $notificationUser->notification->content,
                    'createdBy' =>
                        $notificationUser->notification->creator->first_name,
                    'createdAt' => Carbon::make(
                        $notificationUser->created_at
                    )?->format('Y-m-d H:i'),
                    'sentAt' => Carbon::make(
                        $notificationUser->notification->sent_at
                    )?->format('Y-m-d H:i'),
                    'numbersOfComments' =>
                        $notificationUser->notification->comment_count,
                    'comments' => $notificationUser->notification->comment->map(
                        function ($item) {
                            return [
                                'id' => $item->id,
                                'comment' => $item->comment,
                                'commentedAt' => Carbon::make(
                                    $item->created_at
                                )?->format('Y-m-d H:i'),
                                'commentedBy' =>
                                    $item->user_type ===
                                    NotificationComment::USER_TYPE_2
                                        ? Student::query()
                                            ->where('id', $item->created_by)
                                            ->first(['id', 'full_name'])
                                            ->full_name
                                        : $item->user?->first_name,
                                'numberOfReplies' => $item->children_count,
                                'subComments' => $item->children->map(function (
                                    $item
                                ) {
                                    return [
                                        'id' => $item->id,
                                        'comment' => $item->comment,
                                        'commentedAt' => Carbon::make(
                                            $item->created_at
                                        )?->format('Y-m-d H:i'),
                                        'commentedBy' =>
                                            $item->user_type ===
                                            NotificationComment::USER_TYPE_2
                                                ? Student::query()
                                                    ->where(
                                                        'id',
                                                        $item->created_by
                                                    )
                                                    ->first(['id', 'full_name'])
                                                    ->full_name
                                                : $item->user?->first_name
                                    ];
                                })
                            ];
                        }
                    ),
                    'activityAlertCount' =>
                        (int) $notificationUser->notification->new_comments
                ]
            ]);
        }
        $notificationUser->load([
            'notification' => function ($query) {
                $query
                    ->select([
                        'id',
                        'title',
                        'content',
                        'category_id',
                        'created_by',
                        'sent_at',
                        'new_comments'
                    ])
                    ->withCount(['comment'])
                    ->with([
                        'category' => function ($builder) {
                            $builder->select(['id', 'title']);
                        },
                        'tags' => function ($builder) {
                            $builder->select([
                                'id',
                                'notification_id',
                                'tag_id'
                            ]);
                        },
                        'tags.notificationTag' => function ($builder) {
                            $builder->select(['id', 'title']);
                        },
                        'creator' => function ($builder) {
                            $builder->select(['id', 'first_name']);
                        }
                    ]);
            }
        ]);
        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $notificationUser->id,
                'title' => $notificationUser->notification->title,
                'category' => $notificationUser->notification->category->title,
                'tag' => $notificationUser->notification->tags->first()
                    ?->notificationTag?->title,
                'description' => $notificationUser->notification->content,
                'createdBy' =>
                    $notificationUser->notification->creator->first_name,
                'createdAt' => Carbon::make(
                    $notificationUser->created_at
                )?->format('Y-m-d H:i'),
                'sentAt' => Carbon::make(
                    $notificationUser->notification->sent_at
                )?->format('Y-m-d H:i'),
                'numbersOfComments' =>
                    $notificationUser->notification->comment_count,
                'activityAlertCount' =>
                    (int) $notificationUser->notification->new_comments
            ]
        ]);
    }

    /**
     * @param StoreStudentNotificationCommentRequest $request
     * @param NotificationUser $notificationUser
     * @return JsonResponse
     */
    public function storeComment(
        StoreStudentNotificationCommentRequest $request,
        NotificationUser $notificationUser
    ): JsonResponse {
        NotificationComment::query()->create([
            'notification_id' => $notificationUser->notification->id,
            'comment' => $request->input('comment'),
            'parent_id' => $request->input('parentCommentId'),
            'created_by' => auth('student')->user()->id,
            'user_type' => NotificationComment::USER_TYPE_2
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Comment created successfully'
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function bell(): JsonResponse
    {
        $query = auth('student')
            ->user()
            ?->notification_user()
            ->whereNull('read_at')
            ->with([
                'notification' => function ($query) {
                    $query
                        ->select([
                            'id',
                            'title',
                            'content',
                            'category_id',
                            'created_by',
                            'sent_at',
                            'new_comments'
                        ])
                        ->withCount(['comment'])
                        ->with([
                            'category' => function ($builder) {
                                $builder->select(['id', 'title']);
                            },
                            'tags' => function ($builder) {
                                $builder->select([
                                    'id',
                                    'notification_id',
                                    'tag_id'
                                ]);
                            },
                            'tags.notificationTag' => function ($builder) {
                                $builder->select(['id', 'title']);
                            },
                            'creator' => function ($builder) {
                                $builder->select(['id', 'first_name']);
                            }
                        ]);
                }
            ])
            ->orderByDesc(
                Notification::query()
                    ->select('sent_at')
                    ->whereColumn(
                        'notification.id',
                        'notification_user.notification_id'
                    )
            );
        return response()->json([
            'status' => 'success',
            'data' => StudentNotificationResource::collection(
                $query->take(5)->get()
            ),
            'meta' => [
                'totalUnread' => $query->count()
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function readAll(): JsonResponse
    {
        auth('student')
            ->user()
            ?->notification_user()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'status' => 'success',
            'message' => 'Read successful'
        ]);
    }
}
