<?php

namespace Modules\Forum\Http\Traits;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;

trait ForumTrait
{
    use VanillaForumTrait;

    /**
     * @return JsonResponse|string
     */
    public function listFeatureDiscussions(): JsonResponse|string
    {
        try {
            $data = $this->getAllDiscussions(
                '/discussions',
                auth()->user()->forum_access_token
            );
            $data = collect($data);
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        return studentApiResponse(
            $data
                ->sortByDesc('countComments')
                ->take(6)
                ->values()
                ->all(),
            null,
            1
        );
    }

    /**
     * @param $id
     * @return JsonResponse|string
     */
    public function bookmarkDiscussion($id): JsonResponse|string
    {
        try {
            $this->request(
                "/discussions/{$id}/bookmark",
                'put',
                auth()->user()->forum_access_token,
                ['bookmarked' => true]
            )->json();
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse('', null, 1);
    }

    /**
     * @return JsonResponse|string
     */
    public function listBookmarkedDiscussions(): JsonResponse|string
    {
        try {
            $response = $this->request(
                '/discussions/bookmarked',
                'get',
                auth()->user()->forum_access_token
            )->json();
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @return JsonResponse|string
     */
    public function indexDiscussion(): JsonResponse|string
    {
        $rows = !is_null(request('rows')) ? request('rows') : 15;
        $url = "/discussions?sort=-dateInserted&limit={$rows}&";
        if (!is_null(request('pageNum'))) {
            $url =
                '/discussions?sort=-dateInserted&page=' .
                request('pageNum') .
                "&limit={$rows}&";
        }
        try {
            $response = $this->getAllDiscussions(
                $url,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        return studentApiResponse($response, null, 1);
    }

    /**
     * @return JsonResponse|string
     */
    public function getMyProfile(): JsonResponse|string
    {
        try {
            $response = $this->getMe(auth()->user()->forum_access_token);
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        return studentApiResponse($response, null, 1);
    }
}
