<?php

namespace Modules\Forum\Http\Traits;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Modules\Forum\Http\Requests\Discussion\Comments\StoreAndUpdateDiscussionCommentRequest;
use Modules\Forum\Http\Requests\Discussion\Comments\StoreDraftCommentRequest;
use Modules\Forum\Http\Requests\Discussion\StoreDraftDiscussionRequest;

trait ForumTrait
{
    use VanillaForumTrait;

    /**
     * @return JsonResponse|string
     */
    public function indexFeatureDiscussions(): JsonResponse|string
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
    public function indexBookmarkDiscussions($id): JsonResponse|string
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
    public function indexDiscussions(): JsonResponse|string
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
     * @param StoreDraftDiscussionRequest $request
     * @return JsonResponse|string
     */
    public function storeDraftDiscussion(
        StoreDraftDiscussionRequest $request
    ): JsonResponse|string {
        try {
            $response = $this->postDraftForDiscussion(
                $request->get('title'),
                $request->get('category_id'),
                $request->get('body'),
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param StoreDraftCommentRequest $request
     * @param $discussionId
     * @return JsonResponse|string
     */
    public function storeDraftComment(
        StoreDraftCommentRequest $request,
        $discussionId
    ): JsonResponse|string {
        try {
            $response = $this->postDraftForComment(
                $request->get('body'),
                $discussionId,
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
    public function showMyProfile(): JsonResponse|string
    {
        try {
            $response = $this->getMe(auth()->user()->forum_access_token);
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        return studentApiResponse($response, null, 1);
    }

    /**
     * @return JsonResponse|string
     */
    public function showMyActivity(): JsonResponse|string
    {
        try {
            $getAllDiscussionForActivityResponse = $this->getAllDiscussionForActivity(
                auth()->user()->forum_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        try {
            $getAllCommentsForActivityResponse = $this->getAllCommentsForActivity(
                auth()->user()->forum_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        $response['discussionActivity'] = $getAllDiscussionForActivityResponse;
        $response['commentActivity'] = $getAllCommentsForActivityResponse;
        $response['getProfileJoinDate'] = $this->getMe(
            auth()->user()->forum_access_token
        );

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param $discussionId
     * @return JsonResponse|string
     */
    public function showDiscussionDetails($discussionId): JsonResponse|string
    {
        try {
            $discussionResponse = $this->getDiscussion(
                $discussionId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        try {
            $categoryResponse = $this->getCategory(
                $discussionResponse['categoryID'],
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        try {
            $discussionCommentsResponse = $this->getDiscussionComments(
                $discussionId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        foreach ($discussionCommentsResponse as $key => $val) {
            $userResponse = $this->getUser(
                $val['insertUserID'],
                auth()->user()->forum_access_token
            );
            $discussionCommentsResponse[$key]['insertedUserName'] =
                $userResponse['name'];
        }

        $discussionResponse['categoryName'] = $categoryResponse['name'];

        $discussionResponse['comments'] = $discussionCommentsResponse;

        return response()->json([
            'status' => 1,
            'data' => $discussionResponse,
            'stuForumId' => auth()->user()->forum_id
        ]);
    }

    /**
     * @param StoreAndUpdateDiscussionCommentRequest $request
     * @param $discussionID
     * @return JsonResponse|string
     */
    public function storeComment(
        StoreAndUpdateDiscussionCommentRequest $request,
        $discussionID
    ): JsonResponse|string {
        try {
            $response = $this->addComment(
                $request->get('body'),
                $discussionID,
                auth()->user()->forum_access_token,
                'markdown'
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param StoreAndUpdateDiscussionCommentRequest $request
     * @param $discussionID
     * @param $commentID
     * @return JsonResponse|string
     */
    public function updateComment(
        StoreAndUpdateDiscussionCommentRequest $request,
        $discussionID,
        $commentID
    ): JsonResponse|string {
        try {
            $response = $this->editComment(
                $commentID,
                $request->get('body'),
                $discussionID,
                auth()->user()->forum_access_token,
                'markdown'
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }
}
