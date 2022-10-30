<?php

namespace Modules\StudentForum\Http\Controllers;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Forum\Http\Traits\VanillaForumTrait;
use Modules\StudentForum\Http\Resources\AllCategoriesResource;
use Modules\StudentForum\Http\Resources\IndexDiscussionResource;

class StudentForumController extends Controller
{
    use VanillaForumTrait;

    /**
     * @return JsonResponse
     */
    public function indexDiscussion(): JsonResponse
    {
        $rows = 10;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $url = "/discussions?sort=-dateInserted&limit={$rows}&expand=category";

        if (request()?->has('categoryId')) {
            $url .= '&' . 'categoryID=' . request('categoryId');
        }

        if (request()?->has('page')) {
            $url .= '&' . 'page=' . request('page');
        }

        if (request()?->has('author')) {
            $url .= '&' . 'insertUserID=' . request('author');
        }

        if (request()?->has('startDate')) {
            $url .= '&' . 'dateInserted=>=' . request('startDate');
        }

        if (request()?->has('endDate')) {
            $url .= '&' . 'dateInserted=<=' . request('endDate');
        }

        $student = auth('student')->user();

        $discussions = $this->getAllDiscussions(
            $url,
            $student?->forum_access_token
        );

        $total = $this->getAllDiscussionsPageNum(
            $url,
            $student?->forum_access_token
        );

        return response()->json([
            'status' => 'success',
            'data' => IndexDiscussionResource::collection($discussions),
            'meta' => [
                'total' =>
                    $total !== ''
                        ? (int) $total
                        : collect($discussions)->count(),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $rows,
                'userForumId' => $student?->forum_id
            ]
        ]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function storeDraftDiscussion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'categoryId' => ['required'],
            'tag' => ['nullable', 'array'],
            'tag.*.tag' => ['required_with:tag', 'string']
        ]);

        if ($request->has('tag')) {
            $tagCollection = collect($request->input('tag'))
                ->pluck('tag')
                ->values()
                ->all();

            $data = $this->storeDiscussionDraft(
                $validated['title'],
                $validated['categoryId'],
                $validated['description'],
                $tagCollection,
                auth('student')->user()->forum_access_token
            );
        } else {
            $data = $this->storeDiscussionDraft(
                $validated['title'],
                $validated['categoryId'],
                $validated['description'],
                [],
                auth('student')->user()->forum_access_token
            );
        }

        if ($data->status() === 201) {
            return response()->json([
                'status' => 'success',
                'message' => 'Discussion draft successful'
            ]);
        }

        return response()->json(
            [
                'status' => 'error',
                'message' => 'Discussion draft unsuccessful! Please try again'
            ],
            422
        );
    }

    /**
     * @param Request $request
     * @param $draftId
     * @return JsonResponse
     */
    public function updateDraftDiscussion(
        Request $request,
        $draftId
    ): JsonResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'categoryId' => ['required'],
            'tag' => ['nullable', 'array'],
            'tag.*.tag' => ['required_with:tag', 'string']
        ]);
        if ($request->has('tag')) {
            $tagCollection = collect($request->input('tag'))
                ->pluck('tag')
                ->values()
                ->all();

            $data = $this->updateDiscussionDraft(
                $draftId,
                $validated['title'],
                $validated['categoryId'],
                $validated['description'],
                $tagCollection,
                auth('student')->user()->forum_access_token
            );
        } else {
            $data = $this->updateDiscussionDraft(
                $draftId,
                $validated['title'],
                $validated['categoryId'],
                $validated['description'],
                [],
                auth('student')->user()->forum_access_token
            );
        }

        if ($data->status() === 200) {
            return response()->json([
                'status' => 'success',
                'message' => 'Discussion draft edit successful'
            ]);
        }

        return response()->json(
            [
                'status' => 'error',
                'message' =>
                    'Discussion draft edit unsuccessful! Please try again'
            ],
            422
        );
    }

    /**
     * @return JsonResponse
     */
    public function indexFeatureDiscussion(): JsonResponse
    {
        $student = auth('student')->user();

        try {
            $data = $this->getAllDiscussions(
                '/discussions?expand=category',
                $student?->forum_access_token
            );
            $data = collect($data);
        } catch (RequestException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
        return response()->json([
            'status' => 'success',
            'data' => IndexDiscussionResource::collection(
                $data
                    ->sortByDesc('countComments')
                    ->take(6)
                    ->values()
                    ->all()
            ),
            'meta' => [
                'userForumId' => $student?->forum_id
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function indexStudentDiscussion(): JsonResponse
    {
        $student = auth('student')->user();

        try {
            $data = $this->getUserDiscussions(
                $student?->forum_id,
                $student?->forum_access_token
            );
        } catch (RequestException $e) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' =>
                        'Get discussions unsuccessful! Please try again'
                ],
                422
            );
        }

        return response()->json([
            'status' => 'success',
            'data' => IndexDiscussionResource::collection($data)
        ]);
    }

    /**
     * @param $discussionId
     * @return JsonResponse
     */
    public function removeDiscussion($discussionId): JsonResponse
    {
        $student = auth('student')->user();

        try {
            $data = $this->deleteDiscussion(
                $discussionId,
                $student?->forum_access_token
            );
        } catch (RequestException $e) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' =>
                        'Removing Discussion unsuccessful! Please try again'
                ],
                422
            );
        }

        if (is_null($data)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Discussion removed'
            ]);
        }

        return response()->json(
            [
                'status' => 'error',
                'message' =>
                    'Removing Discussion unsuccessful! Please try again'
            ],
            422
        );
    }

    /**
     * @return JsonResponse
     */
    public function indexCategory(): JsonResponse
    {
        $url = '/categories';

        if (request()?->has('parentCategoryId')) {
            $url .=
                '?parentCategoryId=' . request()?->input('parentCategoryId');
        }

        try {
            $data = $this->allCategories($url, env('VANILLA_ADMIN_TOKEN'));
        } catch (RequestException $e) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Please try again'
                ],
                422
            );
        }

        return response()->json([
            'status' => 'error',
            'data' => AllCategoriesResource::collection($data)
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function indexBreadCrumbs(): JsonResponse
    {
        $student = auth('student')->user();

        $url = '/categories';
        $allCategories = $this->allFlatCategories();
        if (!request()?->has('CategoryId')) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    [
                        'name' => 'Home',
                        'categoryID' => null
                    ]
                ]
            ]);
        }

        $url .= '?categoryID=' . request()?->input('CategoryId');
        try {
            $request = $this->allCategories($url, env('VANILLA_ADMIN_TOKEN'));
            if (empty($request)) {
                return response()->json(
                    [
                        'status' => 'error',
                        'message' => 'Please try again'
                    ],
                    422
                );
            }

            $data = collect($request);

            $breadCrumbs = collect($data->pluck('breadcrumbs')[0]);
        } catch (RequestException $e) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Please try again'
                ],
                422
            );
        }
        return response()->json([
            'status' => 'success',
            'data' => $breadCrumbs->map(function ($item) use ($allCategories) {
                return [
                    'categoryID' =>
                        $allCategories
                            ->where('name', '=', $item['name'])
                            ->first()['id'] ?? null,
                    'name' => $item['name']
                ];
            })
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function indexBookmarkedDiscussions(): JsonResponse
    {
        $student = auth('student')->user();

        try {
            $data = $this->getUserBookmarkedDiscussions(
                $student?->forum_access_token
            );
            $data = collect($data);
        } catch (RequestException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
        return response()->json([
            'status' => 'success',
            'data' => $data
                ->map(function ($item) {
                    $student = auth('student')->user();
                    $catName = $this->getCategory(
                        $item['categoryID'],
                        $student?->forum_access_token
                    );
                    if($catName){
                        $category_name = $catName['name'];
                    } else{
                        $category_name = null;
                    }
                    return [
                        'discussionID' => $item['discussionID'],
                        'type' => $item['type'],
                        'name' => $item['name'],
                        'body' => $item['excerpt'],
                        'categoryID' => $item['categoryID'],
                        // 'catName' => $item['category']['name'] ?? null,
                        'catName' => $category_name ?? null,
                        'bookmarked' => $item['bookmarked'],
                        'countComments' => $item['countComments'],
                        'dateInserted' => $item['dateInserted'],
                        'userName' => $item['insertUser']['name']
                    ];
                })
                ->all()
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function indexDiscussionsTags(): JsonResponse
    {
        $student = auth('student')->user();

        try {
            $data = $this->getAllTags($student?->forum_access_token);
            $data = collect($data);
        } catch (RequestException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
        return response()->json([
            'status' => 'success',
            'data' => $data->map(function ($item) {
                return [
                    'tagID' => $item['tagID'],
                    'name' => $item['name'],
                    'urlcode' => $item['urlcode']
                ];
            })
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function recursiveCategory(): JsonResponse
    {
        $data = request()?->has('parentCategoryId')
            ? $this->allSortedCategories(request()?->input('parentCategoryId'))
            : $this->allSortedCategories();

        $allCategories = collect();

        collect($data)->map(function ($item) use ($allCategories) {
            $allCategories->push([
                'id' => $item['categoryID'],
                'name' => $item['name'],
                'level' => $item['depth'] - 1
            ]);
            $this->pushChildrenForRecursiveCategory(
                $item['children'],
                $allCategories
            );
        });

        return response()->json([
            'status' => 'success',
            'data' => $allCategories->all()
        ]);
    }

    /**
     * @param $item
     * @param $allCategories
     * @return void
     */
    private function pushChildrenForRecursiveCategory(
        $item,
        $allCategories
    ): void {
        if (count($item) > 0) {
            collect($item)->map(function ($newItem) use ($allCategories) {
                $allCategories->push([
                    'id' => $newItem['categoryID'],
                    'name' => $newItem['name'],
                    'level' => $newItem['depth'] - 1
                ]);
                $this->pushChildrenForRecursiveCategory(
                    $newItem['children'],
                    $allCategories
                );
            });
        }
    }

    /**
     * @param Request $request
     * @param $discussionId
     * @return JsonResponse
     */
    public function storeDiscussionBookmark(
        Request $request,
        $discussionId
    ): JsonResponse {
        $validated = $request->validate([
            'bookmark' => 'required|bool'
        ]);

        $url = "/discussions/{$discussionId}/bookmark";

        $data = $this->request(
            $url,
            'put',
            auth('student')->user()->forum_access_token,
            [
                'bookmarked' => $validated['bookmark']
            ]
        );

        if ($data->status() === 200) {
            if($validated['bookmark'] == true){
                return response()->json([
                    'status' => 'success',
                    'message' => 'Discussion Bookmarked successfully'
                ]);
            }
            return response()->json([
                'status' => 'success',
                'message' => 'Bookmark Removed Successfully'
            ]);
        }

        return response()->json(
            [
                'status' => 'error',
                'message' => 'Bookmark unsuccessful! Please try again'
            ],
            422
        );
    }

    /**
     * @param Request $request
     * @param $discussionId
     * @return JsonResponse
     */
    public function updateDiscussion(
        Request $request,
        $discussionId
    ): JsonResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'categoryId' => ['required'],
            'tag' => ['nullable', 'array'],
            'tag.*' => ['required_with:tag']
        ]);

        $url = "/discussions/{$discussionId}";

        $data = $this->request(
            $url,
            'patch',
            auth('student')->user()->forum_access_token,
            [
                'body' => $validated['description'],
                'format' => 'markdown',
                'name' => $validated['title'],
                'categoryID' => $validated['categoryId']
            ]
        );

        if ($request->has('tag')) {
            foreach ($request->get('tag') as $val) {
                $tagID[] = substr($val['tag'], 0, strpos($val['tag'], '&'));
                $urlCode[] = substr($val['tag'], strpos($val['tag'], '&') + 1);
            }
            try {
                $removeTag = $this->ResetDiscussionTag(
                    auth('student')->user()->forum_access_token,
                    $request->get('discussionID')
                );
                $tagResponse = $this->addTagToDiscussion(
                    $tagID,
                    $urlCode,
                    $request->get('discussionID'),
                    auth('student')->user()->forum_access_token
                );
            } catch (RequestException $e) {
                return response()->json(
                    [
                        'status' => 'error',
                        'message' => $e->getMessage()
                    ],
                    422
                );
            }
        }

        if ($data->status() === 200) {
            return response()->json([
                'status' => 'success',
                'message' => 'Discussion updated successfully'
            ]);
        }

        return response()->json(
            [
                'status' => 'error',
                'message' => 'Discussion update unsuccessful! Please try again'
            ],
            422
        );
    }

    /**
     * @param Request $request
     * @param $discussionId
     * @param $commentId
     * @return JsonResponse
     */
    public function updateDiscussionComment(
        Request $request,
        $discussionId,
        $commentId
    ): JsonResponse {
        $validated = $request->validate([
            'comment' => 'required|string'
        ]);

        $data = $this->updateForumComment(
            $discussionId,
            $commentId,
            $validated['comment'],
            auth('student')->user()->forum_access_token
        );

        if ($data->status() === 200) {
            return response()->json([
                'status' => 'success',
                'message' => 'Edit comment successful'
            ]);
        }

        return response()->json(
            [
                'status' => 'error',
                'message' => 'Edit comment unsuccessful! Please try again'
            ],
            422
        );
    }

    /**
     * @return JsonResponse
     */
    public function discussionUsers(): JsonResponse
    {
        $url = '/users?limit=500';
        if (request()?->has('userForumId')) {
            $url .= '&userID=' . request()?->input('userForumId');
        }

        $data = $this->getAllUser($url);

        if ($data->status() === 200) {
            $collection = collect($data->json());
            return response()->json([
                'status' => 'success',
                'data' => $collection->map(
                    fn($item) => [
                        'userForumId' => $item['userID'],
                        'name' => $item['name']
                    ]
                )
            ]);
        }

        return response()->json(
            [
                'status' => 'error',
                'message' => 'Edit comment unsuccessful! Please try again'
            ],
            422
        );
    }
}
