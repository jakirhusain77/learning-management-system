<?php

namespace Modules\Forum\Http\Traits;

use Arr;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Forum\Http\Requests\Discussion\Comments\NewStoreAndUpdateDiscussionCommentRequest;
use Modules\Forum\Http\Requests\Discussion\Comments\NewStoreDraftCommentRequest;
use Modules\Forum\Http\Requests\Discussion\Comments\StoreAndUpdateDiscussionCommentRequest;
use Modules\Forum\Http\Requests\Discussion\Comments\StoreDraftCommentRequest;
use Modules\Forum\Http\Requests\Discussion\NewStoreDiscussionRequest;
use Modules\Forum\Http\Requests\Discussion\NewStoreDraftDiscussionRequest;
use Modules\Forum\Http\Requests\Discussion\NewUpdateDiscussionRequest;
use Modules\Forum\Http\Requests\Discussion\StoreBookmarkedRequest;
use Modules\Forum\Http\Requests\Discussion\StoreDiscussionRequest;
use Modules\Forum\Http\Requests\Discussion\StoreDraftDiscussionRequest;
use Modules\Forum\Http\Requests\Discussion\UpdateDiscussionRequest;
use Modules\Student\Entities\Student;

trait ForumTrait
{
    use VanillaForumTrait;

    public $testArr = [];

    /**
     * @return mixed
     */
    public function indexFeatureDiscussions(): mixed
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
     * @return mixed
     */
    public function indexBookmarkDiscussions(
        StoreBookmarkedRequest $request
    ): mixed {
        $bookmark = false;
        if ($request->get('bookmarked') == 'false') {
            $bookmark = true;
        }
        try {
            $data = $this->request(
                "/discussions/{$request->get('id')}/bookmark",
                'put',
                auth()->user()->forum_access_token,
                ['bookmarked' => $bookmark]
            )->json();
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($data['bookmarked'], null, 1);
    }

    /**
     * @return mixed
     */
    public function indexDrafts(): mixed
    {
        try {
            $response = $this->getAllDrafts(auth()->user()->forum_access_token);
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        foreach ($response as $key => $val) {
            $response[$key]['allCategory'] = $this->childCategory(
                auth()->user()->forum_access_token
            );
            if (isset($val['parentRecordID'])) {
                if ($val['parentRecordID'] > 0) {
                    if (isset($response[$key]['discussionDetails'])) {
                        $response[$key][
                            'discussionDetails'
                        ] = $this->getDiscussion(
                            $val['parentRecordID'],
                            auth()->user()->forum_access_token
                        );
                    } else {
                        $response[$key]['discussionDetails'] = null;
                    }
                }
            }
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @return mixed
     */
    public function draft_list(): mixed
    {
        try {
            $response = $this->getAllDrafts(auth()->user()->forum_access_token);
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        foreach ($response as $key => $val) {
            $response[$key]['allCategory'] = $this->childCategory(
                auth()->user()->forum_access_token
            );
            if (isset($val['parentRecordID'])) {
                if ($val['parentRecordID'] > 0) {
                    if (isset($response[$key]['discussionDetails'])) {
                        $response[$key][
                            'discussionDetails'
                        ] = $this->getDiscussion(
                            $val['parentRecordID'],
                            auth()->user()->forum_access_token
                        );
                    } else {
                        $response[$key]['discussionDetails'] = null;
                    }
                }
            }
        }
        $final_result = [];
        if (!is_null($response)) {
            foreach ($response as $val) {
                $title =
                    $val['recordType'] == 'comment'
                        ? $val['attributes']['body']
                        : $val['attributes']['name'];
                array_push($final_result, [
                    'draftID' => $val['draftID'],
                    'recordType' => $val['recordType'],
                    'dateInserted' => $val['dateInserted'],
                    'dateUpdated' => $val['dateUpdated'],
                    'title' => $title
                ]);
            }
            // $response = Arr::only($response, [
            //     'draftID',
            //     'recordType',
            //     'dateInserted',
            //     'dateUpdated'
            // ]);
        }
        return [
            'status' => 'success',
            'data' => $final_result
        ];
    }

    public function draft_details($draft_id)
    {
        try {
            $response = $this->getSingleDrafts(
                $draft_id,
                auth('student')->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        // return $response;
        if (isset($response['status']) && $response['status'] == 404) {
            return $response;
        }
        if (count($response) > 0) {
            $response['attributes']['categoryID'] = 2; // static
            $response['attributes']['categoryName'] = 'General'; // static

            /******************Dipanjan******************/
            if (
                isset($response['attributes']['tags']) &&
                $response['attributes']['tags']
            ) {
                $tags = explode(',', $response['attributes']['tags']);
                foreach ($tags as $tag) {
                    $response['attributes']['tag'][] = (object) ['tag' => $tag];
                }
            } else {
                $response['attributes']['tag'] = [];
            }
            unset($response['attributes']['tags']);

            if ($response['recordType'] == 'comment') {
                $response['attributes']['discussionID'] =
                    $response['parentRecordID'];
            }
            /***************************************/

            $final_result = Arr::only($response, [
                'draftID',
                'recordType',
                'attributes'
            ]);
        } else {
            $final_result = null;
        }
        return [
            'status' => 'success',
            'data' => $final_result
        ];
    }

    /**
     * @return mixed
     */
    public function listSearchDiscussions(): mixed
    {
        try {
            $response = $this->searchDiscussion(
                request('query') ?? '',
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    public function discussionSearch(Request $request): mixed
    {
        $request->validate([
            'search' => ['required']
        ]);
        try {
            $response = $this->searchDiscussion(
                request('search') ?? '',
                auth('student')->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        if (count($response) > 0) {
            $final_result = [];
            foreach ($response as $value) {
                // get category
                $categoryResponse = $this->getCategory(
                    $value['categoryID'],
                    auth('student')->user()->forum_access_token
                );
                $insert_user = Student::where(
                    'forum_id',
                    $value['insertUserID']
                )->first();
                array_push($final_result, [
                    'recordType' => $value['type'],
                    'type' => $value['type'],
                    'body' => $value['body'],
                    'bodyPlainText' => strip_tags($value['body']),
                    'categoryID' => $value['categoryID'],
                    'name' => $value['name'],
                    'dateInserted' => $value['dateInserted'],
                    'insertUserID' => $value['insertUserID'],
                    'discussionID' => $value['discussionID'],
                    'catName' => $categoryResponse['name'],
                    'countComments' => $value['countComments'],
                    'insertUser' => $insert_user->full_name ?? null
                ]);
            }
            return [
                'status' => 'success',
                'data' => $final_result
            ];
        }
        return [
            'status' => 'success',
            'data' => []
        ];
    }

    /**
     * @return mixed
     */
    public function autoCompleteSearchDiscussions(Request $request): mixed
    {
        $title = $request->title ?? '';
        try {
            $response = $this->completeSearch(
                $title,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        if (count($response) > 0) {
            foreach ($response as $key => $value) {
                $categoryResponse = $this->getCategory(
                    $value['categoryID'],
                    auth()->user()->forum_access_token
                );
                $response[$key]['catName'] = $categoryResponse['name'];
            }
        }
        return studentApiResponse($response, null, 1);
    }

    /**
     * @param UpdateDiscussionRequest $request
     * @param $discussionId
     * @return mixed
     */
    public function updateDiscussion(UpdateDiscussionRequest $request): mixed
    {
        //    return $removeTag = $this->ResetDiscussionTag(auth()->user()->forum_access_token,$request->get('discussionID'));
        try {
            $response = $this->editDiscussion(
                $request->get('title'),
                $request->get('desc'),
                $request->get('discussionID'),
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        if ($request->has('tag')) {
            foreach ($request->get('tag') as $val) {
                $tagID[] = substr($val, 0, strpos($val, '&'));
                $urlCode[] = substr($val, strpos($val, '&') + 1);
            }
            try {
                $removeTag = $this->ResetDiscussionTag(
                    auth()->user()->forum_access_token,
                    $request->get('discussionID')
                );
                $tagResponse = $this->addTagToDiscussion(
                    $tagID,
                    $urlCode,
                    $request->get('discussionID'),
                    auth()->user()->forum_access_token
                );
            } catch (RequestException $e) {
                return $e->getMessage();
            }
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param NewUpdateDiscussionRequest $request
     * @param $discussionId
     * @return mixed
     */
    public function discussionUpdate(
        NewUpdateDiscussionRequest $request,
        $discussion_id
    ): mixed {
        //    return $removeTag = $this->ResetDiscussionTag(auth()->user()->forum_access_token,$request->get('discussionID'));
        try {
            $response = $this->editNewDiscussion(
                $request->get('title'),
                $request->get('description'),
                $request->get('categoryId'),
                $discussion_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        if ($request->has('tag')) {
            foreach ($request->get('tag') as $val) {
                $tagID[] = substr($val['tag'], 0, strpos($val['tag'], '&'));
                $urlCode[] = substr($val['tag'], strpos($val['tag'], '&') + 1);
            }
            try {
                $removeTag = $this->ResetDiscussionTag(
                    auth()->user()->forum_access_token,
                    $discussion_id
                );
                $tagResponse = $this->addTagToDiscussion(
                    $tagID,
                    $urlCode,
                    $discussion_id,
                    auth()->user()->forum_access_token
                );
            } catch (RequestException $e) {
                return $e->getMessage();
            }
        }

        return [
            'status' => 'success',
            'message' => 'Discussion Update Successful'
        ];

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param $discussionId
     * @return mixed
     */
    public function destroyDiscussion($discussionId): mixed
    {
        try {
            $response = $this->deleteDiscussion(
                $discussionId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param $draftId
     * @return mixed
     */
    public function removeDrafts($draftId): mixed
    {
        try {
            $response = $this->deleteDrafts(
                $draftId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param $draftId
     * @return mixed
     */
    public function draft_remove($draftId): mixed
    {
        $student = auth('student')->user();

        try {
            $response = $this->deleteDrafts(
                $draftId,
                $student?->forum_access_token
            );
        } catch (RequestException $e) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' =>
                        'Removing Draft unsuccessful! Please try again'
                ],
                422
            );
        }

        if (is_null($response)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Draft Removed'
            ]);
        } else {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Removing draft unsuccessful! Please try again'
                ],
                422
            );
        }
    }

    /**
     * @return mixed
     */
    public function listBookmarkedDiscussions(): mixed
    {
        try {
            $response = $this->request(
                '/discussions/bookmarked',
                'get',
                auth('student')->user()->forum_access_token
            )->json();
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        foreach ($response as $key => $val) {
            $catName = $this->getCategory(
                $val['categoryID'],
                auth('student')->user()->forum_access_token
            );
            $response[$key]['catName'] = $catName['name'];
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @return mixed
     */
    public function indexDiscussions($pageNum = null): mixed
    {
        // $rows = !is_null(request('rows')) ? request('rows') : 9;
        $url = '/discussions?sort=-dateInserted&limit=500&';
        if ($pageNum) {
            $url =
                '/discussions?sort=-dateInserted&page=' .
                request('pageNum') .
                '&limit=9&';
        }
        try {
            $response = $this->getAllDiscussions(
                $url,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        $getPageNum = $this->getAllDiscussionsPageNum(
            $url,
            auth()->user()->forum_access_token
        );

        foreach ($response as $key => $val) {
            $catName = $this->getCategory(
                $val['categoryID'],
                auth()->user()->forum_access_token
            );
            $response[$key]['catName'] = $catName['name'];
        }

        if ($pageNum) {
            return [
                'status' => 1,
                'data' => $response,
                'peginate' => $getPageNum,
                'stuForumId' => auth()->user()->forum_id,
                'error' => null
            ];
        }
        return [
            'status' => 1,
            'data' => $response
        ];
    }

    public function storeDiscussions(StoreDiscussionRequest $request)
    {
        try {
            $response = $this->postDiscussion(
                $request->get('title'),
                $request->get('category'),
                $request->get('desc'),
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        if ($request->has('tag')) {
            foreach ($request->get('tag') as $val) {
                $tagID[] = substr($val, 0, strpos($val, '&'));
                $urlCode[] = substr($val, strpos($val, '&') + 1);
            }
            try {
                $tagResponse = $this->addTagToDiscussion(
                    $tagID,
                    $urlCode,
                    $response['discussionID'],
                    auth()->user()->forum_access_token
                );
            } catch (RequestException $e) {
                return $e->getMessage();
            }
        }

        return studentApiResponse($response, null, 1);
    }

    public function storeDiscussion(NewStoreDiscussionRequest $request)
    {
        try {
            $response = $this->postDiscussion(
                $request->get('title'),
                $request->get('categoryId'),
                $request->get('description'),
                auth('student')->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        if ($request->has('tag')) {
            foreach ($request->get('tag') as $val) {
                $tagID[] = substr($val['tag'], 0, strpos($val['tag'], '&'));
                $urlCode[] = substr($val['tag'], strpos($val['tag'], '&') + 1);
            }
            try {
                $tagResponse = $this->addTagToDiscussion(
                    $tagID,
                    $urlCode,
                    $response['discussionID'],
                    auth('student')->user()->forum_access_token
                );
            } catch (RequestException $e) {
                return $e->getMessage();
            }
        }

        if ($response) {
            return [
                'status' => 'success',
                'message' => 'Discussion creation successful'
            ];
        }
    }

    /**
     * @param StoreDraftDiscussionRequest $request
     * @return mixed
     */
    public function storeDraftDiscussion(
        StoreDraftDiscussionRequest $request
    ): mixed {
        try {
            $response = $this->postDraftForDiscussion(
                $request->get('title'),
                $request->get('category'),
                $request->get('desc'),
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param StoreDraftDiscussionRequest $request
     * @return mixed
     */
    public function draftDiscussionStore(
        NewStoreDraftDiscussionRequest $request
    ): mixed {
        try {
            $response = $this->postDraftForDiscussion(
                $request->get('title'),
                $request->get('categoryId'),
                $request->get('description'),
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        if ($request->has('tag')) {
            foreach ($request->get('tag') as $val) {
                $tagID[] = substr($val, 0, strpos($val, '&'));
                $urlCode[] = substr($val, strpos($val, '&') + 1);
            }
            try {
                $tagResponse = $this->addTagToDiscussion(
                    $tagID,
                    $urlCode,
                    $response['draftID'],
                    auth()->user()->forum_access_token
                );
            } catch (RequestException $e) {
                return $e->getMessage();
            }
        }

        if ($response) {
            return [
                'status' => 'success',
                'message' => 'Discussion draft successful'
            ];
        }
    }

    /**
     * @param StoreDraftCommentRequest $request
     * @return mixed
     */
    public function storeDraftComment(StoreDraftCommentRequest $request): mixed
    {
        try {
            $response = $this->postDraftForComment(
                $request->get('comment'),
                $request->get('discussionId'),
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param NewStoreDraftCommentRequest $request
     * @return mixed
     */
    public function draftCommentStore(
        NewStoreDraftCommentRequest $request,
        $discussion_id
    ): mixed {
        try {
            $response = $this->postDraftForComment(
                $request->get('comment'),
                $discussion_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return [
            'status' => 'success',
            'message' => 'Comment Draft Successful'
        ];
    }

    /**
     * @return mixed
     */
    public function draftCommentUpdate(Request $request, $draft_id): mixed
    {
        $validated = $request->validate([
            'comment' => ['required']
        ]);
        try {
            $response = $this->patchDraftForComment(
                $request->get('comment'),
                $draft_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return [
            'status' => 'success',
            'message' => 'Comment Draft Successful'
        ];
    }

    /**
     * @return mixed
     */
    public function showMyProfile(): mixed
    {
        try {
            $response = $this->getMe(auth()->user()->forum_access_token);
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        return studentApiResponse($response, null, 1);
    }

    /**
     * @return mixed
     */
    public function showMyForumId(): mixed
    {
        return auth()->user()->forum_id;
    }

    /**
     * @param $userId
     * @return mixed
     */
    public function indexUserDiscussions(): JsonResponse|string
    {
        try {
            $response = $this->getUserDiscussions(
                auth('student')->user()->forum_id,
                auth('student')->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        return studentApiResponse($response, null, 1);
    }

    /**
     * @return mixed
     */
    public function showMyActivity(): mixed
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
     * @return mixed
     */
    public function showActivity(): mixed
    {
        try {
            $getAllDiscussionForActivityResponse = $this->getAllDiscussionForActivity(
                auth()->user()->forum_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        $allDiscussion = [];
        if (count($getAllDiscussionForActivityResponse) > 0) {
            foreach ($getAllDiscussionForActivityResponse as $value) {
                array_push($allDiscussion, [
                    'discussionID' => $value['discussionID'],
                    'type' => $value['type'],
                    'name' => $value['name'],
                    'body' => $value['body'],
                    'categoryID' => $value['categoryID'],
                    'catName' => null,
                    'bookmarked' => $value['bookmarked'],
                    'countComments' => $value['countComments'],
                    'dateInserted' => $value['dateInserted'],
                    'insertUser' => $value['insertUser']
                ]);
            }
        }

        try {
            $getAllCommentsForActivityResponse = $this->getAllCommentsForActivity(
                auth()->user()->forum_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        $allComment = [];
        if (count($getAllCommentsForActivityResponse) > 0) {
            foreach ($getAllCommentsForActivityResponse as $value) {
                array_push($allComment, [
                    'commentID' => $value['commentID'],
                    'discussionID' => $value['discussionID'],
                    'name' => $value['name'],
                    'body' => $value['body'],
                    'dateInserted' => $value['dateInserted'],
                    'insertUserID' => $value['insertUserID'],
                    'insertedUserName' => null
                ]);
            }
        }

        $response['discussionActivity'] = $allDiscussion;
        $response['commentActivity'] = $allComment;
        $getProfileJoinDate = $this->getMe(auth()->user()->forum_access_token);
        $userInfo = $this->getUser(
            auth()->user()->forum_id,
            auth()->user()->forum_access_token
        );
        $response['getProfileJoinDate'] = Arr::only($getProfileJoinDate, [
            'email',
            'name'
        ]);
        if ($userInfo) {
            $response['getProfileJoinDate']['joiningDate'] =
                $userInfo['dateInserted'];
        } else {
            $response['getProfileJoinDate']['joiningDate'] = null;
        }

        return [
            'status' => 'success',
            'data' => $response
        ];
    }

    /**
     * @param $discussionId
     * @return mixed
     */
    public function showDiscussionDetails($discussionId): mixed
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

    public function discussionDetails($discussionId)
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

        $insertUser['insertUser'] = Arr::only(
            $discussionResponse['insertUser'],
            ['userID', 'name']
        );
        $comments['comments'] = [];
        if (count($discussionResponse['comments']) > 0) {
            foreach ($discussionResponse['comments'] as $value) {
                array_push($comments['comments'], [
                    'commentID' => $value['commentID'],
                    'discussionID' => $value['discussionID'],
                    'name' => $value['name'],
                    'body' => $value['body'],
                    'dateInserted' => $value['dateInserted'],
                    'insertUserID' => $value['insertUserID'],
                    'insertedUserName' => $value['insertedUserName']
                ]);
            }
        }

        $result = [];
        if (count($discussionResponse) > 0) {
            $tags = [];
            if (count($discussionResponse['tags']) > 0) {
                foreach ($discussionResponse['tags'] as $value) {
                    array_push($tags, [
                        'tags' => $value['urlcode'],
                        'tagID' => $value['tagID']
                    ]);
                }
            }
            $discussionResponse = Arr::only($discussionResponse, [
                'discussionID',
                'type',
                'name',
                'body',
                'categoryID',
                'categoryName',
                'countComments',
                'bookmarked',
                'dateInserted'
            ]);
            $results = array_merge($discussionResponse, $insertUser);
            $tag = array_merge($results, ['tags' => $tags]);
            $result = array_merge($tag, $comments);
        }

        return response()->json([
            'status' => 'success',
            'data' => $result,
            'meta' => [
                'userForumId' => auth()->user()->forum_id
            ]
        ]);
    }

    /**
     * @param $discussionId
     * @return mixed
     */
    public function showDiscussion($discussionId): mixed
    {
        try {
            $discussionResponse = $this->getDiscussion(
                $discussionId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($discussionResponse, null, 1);
    }

    /**
     * @param StoreAndUpdateDiscussionCommentRequest $request
     * @param $discussionID
     * @return mixed
     */
    public function storeComment(
        StoreAndUpdateDiscussionCommentRequest $request
    ): mixed {
        try {
            $response = $this->addComment(
                $request->get('comment'),
                $request->get('discussionId'),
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
     * @return mixed
     */
    public function commentStore(
        NewStoreAndUpdateDiscussionCommentRequest $request,
        $discussion_id
    ): mixed {
        try {
            $response = $this->addComment(
                $request->get('comment'),
                $discussion_id,
                auth()->user()->forum_access_token,
                'markdown'
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return [
            'status' => 'success',
            'message' => 'Comment successful'
        ];
    }

    /**
     * @param StoreAndUpdateDiscussionCommentRequest $request
     * @param $discussionID
     * @param $commentID
     * @return mixed
     */
    public function updateComment(
        StoreAndUpdateDiscussionCommentRequest $request
    ): mixed {
        try {
            $response = $this->editComment(
                $request->get('commentId'),
                $request->get('comment'),
                $request->get('discussionId'),
                auth()->user()->forum_access_token,
                'markdown'
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param $commentID
     * @return mixed
     */
    public function destroyComment($commentID): mixed
    {
        try {
            $response = $this->deleteComment(
                $commentID,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param $commentID
     * @return mixed
     */
    public function commentDelete($commentID): mixed
    {
        $comment = $this->getComment(
            $commentID,
            auth()->user()->forum_access_token
        );
        if (count($comment) > 4) {
            if ($comment['insertUser']['userID'] != auth()->user()->forum_id) {
                return response(
                    [
                        'status' => 'error',
                        'message' =>
                            'Delete comment unsuccessful! Please try again'
                    ],
                    422
                );
            }
        } else {
            return response(
                [
                    'status' => 'error',
                    'message' => 'Comment Not Found'
                ],
                422
            );
        }
        try {
            $response = $this->deleteComment(
                $commentID,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return [
            'status' => 'success',
            'message' => 'Comment Deleted'
        ];
    }

    /**
     * @return mixed
     */
    public function indexCategories(): mixed
    {
        try {
            $categoryResponse = $this->allCategories(
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($categoryResponse, null, 1);
    }

    /**
     * @param $categoryId
     * @return mixed
     */
    public function showCategory($categoryId): mixed
    {
        try {
            $categoryResponse = $this->getCategory(
                $categoryId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($categoryResponse, null, 1);
    }

    /**
     * @param $categoryId
     * @return mixed
     */
    public function showSubCategories($categoryId): mixed
    {
        try {
            $categoryResponse = $this->getSubCategories(
                $categoryId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($categoryResponse, null, 1);
    }

    /**
     * @param $categoryName
     * @return mixed
     */
    public function getIdOfCategoryByName(Request $request): mixed
    {
        try {
            $categoryResponse = $this->getIdOfCategory(
                $request->get('name'),
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($categoryResponse, null, 1);
    }

    /**
     * @param $categoryId
     * @return mixed
     */
    public function breadCrubms($categoryId): mixed
    {
        try {
            $categoryResponse = $this->getCategory(
                $categoryId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        // return $categoryResponse['breadcrumbs'];

        return studentApiResponse($categoryResponse['breadcrumbs'], null, 1);
    }

    public function match_tags($discussionID)
    {
        try {
            $tagsResponse = $this->getMatchTags(
                $discussionID,
                auth()->user()->forum_access_token
            );
            foreach ($tagsResponse as $kue => $vue) {
                $arr[] = $vue['tagID'];
            }
            $result = $this->getAllTags(auth()->user()->forum_access_token);

            foreach ($result as $key => $val) {
                if (isset($arr) && $arr) {
                    if (in_array($val['tagID'], $arr)) {
                        $result[$key]['match'] = 1;
                    } else {
                        $result[$key]['match'] = 0;
                    }
                } else {
                    $result[$key]['match'] = 0;
                }
            }
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($result, null, 1);
    }

    /**
     * @return mixed
     */
    public function indexTags(): mixed
    {
        try {
            $response = $this->getAllTags(auth()->user()->forum_access_token);
        } catch (RequestException $e) {
            return $e->getMessage();
        }
        return studentApiResponse($response, null, 1);
    }

    public function childCategory(): mixed
    {
        $lavel = 0;
        try {
            $childCategoryResponse = $this->getChildCategory(
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        $this->buildMenu($childCategoryResponse);

        return [
            'status' => 1,
            'data' => $this->testArr
        ];

        // return studentApiResponse($childCategoryResponse, null, 1);
    }

    function buildMenu($array, $lavel = 0)
    {
        foreach ($array as $item) {
            $str['name'] = $item['name'];
            $str['categoryID'] = $item['categoryID'];
            $str['lavel'] = $lavel;
            $this->testArr[] = $str;
            unset($str);
            if ($item['children']) {
                $this->buildMenu($item['children'], $lavel + 1);
            }
        }
    }

    /**
     * @param $tagId
     * @return mixed
     */
    public function showTag($tagId): mixed
    {
        try {
            $response = $this->getTag(
                $tagId,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($response, null, 1);
    }

    /**
     * @param $category_id
     * @return mixed
     */
    public function discussionByCategory($category_id): mixed
    {
        try {
            $discussionResponse = $this->getDiscussionByCategory(
                $category_id,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        foreach ($discussionResponse as $key => $val) {
            $catName = $this->getCategory(
                $val['categoryID'],
                auth()->user()->forum_access_token
            );
            $discussionResponse[$key]['catName'] = $catName['name'];
        }

        return studentApiResponse($discussionResponse, null, 1);
    }

    public function discussions($discussionID)
    {
        try {
            $discussionResponse = $this->getDiscussionsByTag(
                $discussionID,
                auth()->user()->forum_access_token
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($discussionResponse, null, 1);
    }

    public function getTagById($discussionID)
    {
        try {
            $tagResponse = $this->getTagByDiscussionId(
                auth()->user()->forum_access_token,
                $discussionID
            );
        } catch (RequestException $e) {
            return $e->getMessage();
        }

        return studentApiResponse($tagResponse, null, 1);
    }
}
