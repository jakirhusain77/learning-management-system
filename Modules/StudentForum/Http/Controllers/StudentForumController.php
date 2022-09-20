<?php

namespace Modules\StudentForum\Http\Controllers;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Modules\Forum\Http\Traits\VanillaForumTrait;
use Modules\StudentForum\Http\Resources\AllCategoriesResource;
use Modules\StudentForum\Http\Resources\IndexDiscussionResource;
use phpDocumentor\Reflection\Types\Null_;

class StudentForumController extends Controller
{
    use VanillaForumTrait;

    /**
     * @return JsonResponse
     */
    public function indexDiscussion(): JsonResponse
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        $url = "/discussions?sort=-dateInserted&limit={$rows}&expand=category";

        if (request()?->has('categoryId')) {
            $url .= '&' . 'categoryID=' . request('categoryId');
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

        return response()->json([
            'status' => 'success',
            'data' => IndexDiscussionResource::collection(
                $this->getAllDiscussions($url, env('VANILLA_ADMIN_TOKEN'))
            ),
            'meta' => [
                'total' => $this->getAllDiscussionsHeaders(
                    $url,
                    env('VANILLA_ADMIN_TOKEN')
                ),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $rows,
                'userForumId' => $student?->forum_id
            ]
        ]);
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
        $student = auth('student')->user();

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
     */
    public function indexBreadCrumbs()
    {
        $student = auth('student')->user();

        $url = '/categories';
        $allCategories = collect(
            $this->allCategories($url, env('VANILLA_ADMIN_TOKEN'))
        );
        if (!request()?->has('CategoryId')) {
            return response()->json([
                'status' => 'error',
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
            'status' => 'error',
            'data' => $breadCrumbs->map(function ($item) use ($allCategories) {
                return [
                    'name' => $item['name'],
                    'categoryID' => $this->checkCategoryId(
                        $item['name'],
                        $allCategories
                    )
                ];
            })
        ]);
    }

    private function checkCategoryId($categoryName, Collection $allCategories)
    {
        $children = collect($allCategories->pluck('children'));

        $id = $allCategories->where('name', '=', $categoryName)->first();

        if (!is_null($id)) {
            return $id['categoryID'];
        }

        $id = $children
            ->collapse()
            ->where('name', '=', $categoryName)
            ->first();

        if (!is_null($id)) {
            return $id['categoryID'];
        }

        return null;
    }
}
