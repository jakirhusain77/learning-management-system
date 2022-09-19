<?php

namespace Modules\StudentForum\Http\Controllers;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Forum\Http\Traits\VanillaForumTrait;
use Modules\StudentForum\Http\Resources\IndexDiscussionResource;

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
}
