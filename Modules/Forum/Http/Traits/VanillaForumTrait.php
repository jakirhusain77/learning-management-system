<?php

namespace Modules\Forum\Http\Traits;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

trait VanillaForumTrait
{
    /**
     * Vanilla Forums User Methods
     */


     private string $draftsUrl = '/drafts';

    /**
     * @param $token
     * @return array|mixed
     */
    public function getMe($token): mixed
    {
        return $this->request('/users/me', 'get', $token)->json();
    }

    /**
     * @param $url
     * @param $method
     * @param $token
     * @param array $data
     * @return PromiseInterface|Response
     */
    public function request(
        $url,
        $method,
        $token,
        array $data = []
    ): PromiseInterface|Response {
        if ($method === 'get') {
            return Http::withToken($token)->get(
                env('VANILLA_FORUM_URL') . $url
            );
        }

        if ($method === 'put') {
            return Http::withToken($token)->put(
                env('VANILLA_FORUM_URL') . $url,
                $data
            );
        }

        if ($method === 'patch') {
            return Http::withToken($token)->patch(
                env('VANILLA_FORUM_URL') . $url,
                $data
            );
        }

        if ($method === 'delete') {
            return Http::withToken($token)->delete(
                env('VANILLA_FORUM_URL') . $url,
                $data
            );
        }

        return Http::withToken($token)->post(
            env('VANILLA_FORUM_URL') . $url,
            $data
        );
    }

    /**
     * @param $userId
     * @param $token
     * @return array|mixed
     */
    public function getUserDiscussions($userId, $token): mixed
    {
        return $this->request(
            "/discussions?insertUserID={$userId}&sort=-dateInserted&limit=500&expand=category",
            'get',
            $token
        )->json();
    }

    /**
     * @param $userId
     * @param $token
     * @return array|mixed
     */
    public function getUser($userId, $token): mixed
    {
        return $this->request("/users/{$userId}", 'get', $token)->json();
    }

    /**
     * @param $url
     * @return PromiseInterface|Response
     */
    public function getAllUser($url): PromiseInterface|Response
    {
        return $this->request($url, 'get', env('VANILLA_ADMIN_TOKEN'));
    }

    /**
     * @param $userForumId
     * @param $token
     * @return array|mixed
     */
    public function getAllDiscussionForActivity($userForumId, $token): mixed
    {
        return $this->request(
            "/discussions?insertUserID={$userForumId}&sort=-dateInserted&limit=3",
            'get',
            $token
        )->json();
    }

    /**
     * @param $userForumId
     * @param $token
     * @return array|mixed
     */
    public function getAllCommentsForActivity($userForumId, $token): mixed
    {
        return $this->request(
            "/comments?insertUserID={$userForumId}&sort=-dateInserted&limit=3&",
            'get',
            $token
        )->json();
    }

    /**
     * Vanilla Forums Discussion Methods
     */

    /**
     * @param $url
     * @param $token
     * @return array|mixed
     */
    public function getAllDiscussions($url, $token): mixed
    {
        return $this->request($url, 'get', $token)->json();
    }

    /**
     * @param $token
     * @return array|mixed
     */
    public function getUserBookmarkedDiscussions($token): mixed
    {
        return $this->request(
            '/discussions/bookmarked?expand=all',
            'get',
            $token
        )->json();
    }

    /**
     * @return Collection
     */
    public function allFlatCategories(): Collection
    {
        $data = $this->request(
            '/categories?outputFormat=tree&maxDepth=50',
            'get',
            env('VANILLA_ADMIN_TOKEN')
        )->json();

        $allCategories = collect();
        collect($data)->map(function ($item) use ($allCategories) {
            $allCategories->push([
                'id' => $item['categoryID'],
                'name' => $item['name']
            ]);
            $this->pushChildren($item['children'], $allCategories);
        });

        return $allCategories;
    }

    /**
     * @param $item
     * @param $allCategories
     * @return void
     */
    private function pushChildren($item, $allCategories): void
    {
        if (count($item) > 0) {
            collect($item)->map(function ($newItem) use ($allCategories) {
                $allCategories->push([
                    'id' => $newItem['categoryID'],
                    'name' => $newItem['name']
                ]);
                $this->pushChildren($newItem['children'], $allCategories);
            });
        }
    }

    /**
     * @param $parentCategoryId
     * @return mixed
     */
    public function allSortedCategories($parentCategoryId = null): mixed
    {
        $url = '/categories?outputFormat=tree&maxDepth=50';
        if (!is_null($parentCategoryId)) {
            $url .= '&' . 'parentCategoryID=' . $parentCategoryId;
        }
        return $this->request($url, 'get', env('VANILLA_ADMIN_TOKEN'))->json();
    }

    /**
     * Vanilla Forums Discussion Methods
     */

    /**
     * @param $url
     * @param $token
     * @return array|mixed
     */
    public function getAllDiscussionsPageNum($url, $token): mixed
    {
        return Http::withToken($token)
            ->get(env('VANILLA_FORUM_URL') . $url)
            ->header('X-App-Page-Result-Count');
    }

    /**
     * @param $query
     * @param $token
     * @return array|mixed
     */
    public function searchDiscussion($query, $token): mixed
    {
        return $this->request(
            "/discussions/search?query={$query}",
            'get',
            $token
        )->json();
    }

    /**
     * @param $query
     * @param $token
     * @return array|mixed
     */
    public function completeSearch($query, $token): mixed
    {
        return $this->request("/search?query={$query}", 'get', $token)->json();
    }

    /**
     * @param $discussionId
     * @param $token
     * @return array|mixed
     */
    public function getDiscussion($discussionId, $token): mixed
    {
        return $this->request(
            "/discussions/{$discussionId}?expand=tags",
            'get',
            $token
        )->json();
    }

    /**
     * @param $discussionId
     * @param $token
     * @return array|mixed
     */
    public function getDiscussionComments($discussionId, $token): mixed
    {
        return $this->request(
            "/comments?sort=-dateInserted&discussionID={$discussionId}",
            'get',
            $token
        )->json();
    }

    /**
     * @param $discussionId
     * @param $commentId
     * @param $body
     * @param $token
     * @return PromiseInterface|Response
     */
    public function updateForumComment(
        $discussionId,
        $commentId,
        $body,
        $token
    ): mixed {
        return $this->request("/comments/{$commentId}", 'patch', $token, [
            'body' => $body,
            'discussionID' => $discussionId,
            'format' => 'markdown'
        ]);
    }

    /**
     * @param $title
     * @param $categoryId
     * @param $body
     * @param $token
     * @return array|mixed
     */
    public function postDraftForDiscussion(
        $title,
        $categoryId,
        $body,
        $token
    ): mixed {
        return $this->request($this->draftsUrl, 'post', $token, [
            'attributes' => [
                'body' => $body,
                'categoryID' => $categoryId,
                'closed' => false,
                'format' => 'markdown',
                'groupID' => 0,
                'name' => $title,
                'pinLocation' => 'category',
                'pinned' => true,
                'sink' => true,
                'resolved' => true
            ],
            'parentRecordID' => 0,
            'recordType' => 'discussion'
        ])->json();
    }

    /**
     * @param $title
     * @param $categoryId
     * @param $body
     * @param $token
     * @return array|mixed
     */
    public function postDiscussion($title, $categoryId, $body, $token): mixed
    {
        return $this->request('/discussions', 'post', $token, [
            'body' => $body,
            'categoryID' => $categoryId,
            'closed' => false,
            'format' => 'markdown',
            'groupID' => 0,
            'name' => $title,
            'pinLocation' => 'category',
            'pinned' => true,
            'sink' => true,
            'resolved' => true
        ])->json();
    }

    /**
     * @param $title
     * @param $categoryId
     * @param $body
     * @param $tags
     * @param $token
     * @return PromiseInterface|Response
     */
    public function storeDiscussionDraft(
        $title,
        $categoryId,
        $body,
        $tags,
        $token
    ): PromiseInterface|Response {
        return $this->request($this->draftsUrl, 'post', $token, [
            'attributes' => [
                'body' => $body,
                'categoryID' => $categoryId,
                'closed' => false,
                'tags' => $tags,
                'format' => 'markdown',
                'groupID' => 0,
                'name' => $title,
                'pinLocation' => 'category',
                'pinned' => true,
                'sink' => true,
                'resolved' => true
            ],
            'parentRecordID' => 0,
            'recordType' => 'discussion'
        ]);
    }

    /**
     * @param $draftId
     * @param $title
     * @param $categoryId
     * @param $body
     * @param $tags
     * @param $token
     * @return PromiseInterface|Response
     */
    public function updateDiscussionDraft(
        $draftId,
        $title,
        $categoryId,
        $body,
        $tags,
        $token
    ): PromiseInterface|Response {
        return $this->request("/drafts/{$draftId}", 'patch', $token, [
            'attributes' => [
                'body' => $body,
                'categoryID' => $categoryId,
                'tags' => $tags,
                'format' => 'markdown',
                'name' => $title
            ],
            'parentRecordID' => 0,
            'recordType' => 'discussion'
        ]);
    }

    /**
     * @param $title
     * @param $categoryId
     * @param $body
     * @param $discussionId
     * @param $token
     * @return array|mixed
     */
    public function editDiscussion($title, $body, $discussionId, $token): mixed
    {
        return $this->request("/discussions/{$discussionId}", 'PATCH', $token, [
            'body' => $body,
            'format' => 'markdown',
            'name' => $title
        ])->json();
    }

    /**
     * @param $title
     * @param $categoryId
     * @param $body
     * @param $discussionId
     * @param $token
     * @return array|mixed
     */
    public function editNewDiscussion(
        $title,
        $body,
        $categoryId,
        $discussionId,
        $token
    ): mixed {
        return $this->request("/discussions/{$discussionId}", 'PATCH', $token, [
            'body' => $body,
            'categoryID' => $categoryId,
            'format' => 'markdown',
            'name' => $title
        ])->json();
    }

    /**
     * @param $discussionId
     * @param $token
     * @return array|mixed
     */
    public function deleteDiscussion($discussionId, $token): mixed
    {
        return $this->request(
            "/discussions/{$discussionId}",
            'delete',
            $token
        )->json();
    }

    /**
     * Vanilla Forums Category Methods
     */

    /**
     * @param $url
     * @param $token
     * @return array|mixed
     */
    public function allCategories($url, $token): mixed
    {
        return $this->request($url, 'get', $token)->json();
    }

    /**
     * @param $categoryId
     * @param $token
     * @return array|mixed
     */
    public function getCategory($categoryId, $token): mixed
    {
        return $this->request(
            "/categories/{$categoryId}",
            'get',
            $token
        )->json();
    }

    /**
     * @param $parentCategoryId
     * @param $token
     * @return array|mixed
     */
    public function getSubCategories($parentCategoryId, $token): mixed
    {
        return $this->request(
            "/categories?parentCategoryID={$parentCategoryId}",
            'get',
            $token
        )->json();
    }

    /**
     * @param $categoryName
     * @param $token
     * @return array|mixed
     */
    public function getIdOfCategory($categoryName, $token): mixed
    {
        return $this->request(
            "/categories/search?query={$categoryName}",
            'get',
            $token
        )->json();
    }

    /**
     * @param $token
     * @param int $id
     * @return array|mixed
     */
    public function getChildCategory($token, $id = 10): mixed
    {
        return $this->request(
            "/categories?maxDepth={$id}",
            'get',
            $token
        )->json();
    }

    /**
     * @param $categoryId
     * @param $token
     * @return array|mixed
     */
    public function getDiscussionByCategory($categoryId, $token): mixed
    {
        // /discussions?categoryID=
        return $this->request(
            "/discussions?categoryID={$categoryId}",
            'get',
            $token
        )->json();
    }

    public function getMatchTags($discussionID, $token)
    {
        return $this->request(
            "/discussions/{$discussionID}/tags?",
            'post',
            $token
        )->json();
    }

    public function getDiscussionsByTag($discussionID, $token)
    {
        return $this->request(
            "/discussions/{$discussionID}/tags?",
            'post',
            $token
        )->json();
    }

    /**
     * Vanilla Forums Comments Methods
     */

    /**
     * @param $body
     * @param $discussionID
     * @param $token
     * @param $format
     * @return array|mixed
     */
    public function addComment($body, $discussionID, $token, $format): mixed
    {
        return $this->request('/comments', 'post', $token, [
            'body' => $body,
            'discussionID' => $discussionID,
            'format' => $format
        ])->json();
    }

    public function getComment($commentID, $token): mixed
    {
        return $this->request("/comments/{$commentID}", 'get', $token)->json();
    }

    /**
     * @param $commentID
     * @param $token
     * @return array|mixed
     */
    public function deleteComment($commentID, $token): mixed
    {
        return $this->request(
            "/comments/{$commentID}",
            'delete',
            $token
        )->json();
    }

    /**
     * @param $body
     * @param $discussionId
     * @param $token
     * @return array|mixed
     */
    public function postDraftForComment($body, $discussionId, $token): mixed
    {
        return $this->request($this->draftsUrl, 'post', $token, [
            'attributes' => [
                'body' => $body,
                'format' => 'markdown'
            ],
            'parentRecordID' => $discussionId,
            'recordType' => 'comment'
        ])->json();
    }

    /**
     * @param $body
     * @param $discussionId
     * @param $token
     * @return array|mixed
     */
    public function patchDraftForComment($body, $draftId, $token): mixed
    {
        return $this->request("/drafts/{$draftId}", 'patch', $token, [
            'attributes' => [
                'body' => $body,
                'format' => 'markdown'
            ],
            'parentRecordID' => $draftId,
            'recordType' => 'comment'
        ])->json();
    }

    /**
     * @param $commentId
     * @param $body
     * @param $discussionID
     * @param $token
     * @param $format
     * @return array|mixed
     */
    public function editComment(
        $commentId,
        $body,
        $discussionID,
        $token,
        $format
    ): mixed {
        return $this->request("/comments/{$commentId}", 'patch', $token, [
            'body' => $body,
            'discussionID' => $discussionID,
            'format' => $format
        ])->json();
    }

    /**
     * Vanilla Forum Tag Methods
     */

    /**
     * @param $tags
     * @param $discussionID
     * @param $token
     * @return array|mixed
     */
    public function addTagToDiscussion(
        $tags,
        $urlcodes,
        $discussionID,
        $token
    ): mixed {
        return $this->request(
            "/discussions/{$discussionID}/tags",
            'post',
            $token,
            [
                'tagIDs' => $tags,
                'urlcodes' => $urlcodes
            ]
        )->json();
    }

    /**
     * Vanilla Forum Drafts Methods
     */

    /**
     * @param $token
     * @return array|mixed
     */
    public function getAllDrafts($token): mixed
    {
        return $this->request($this->draftsUrl, 'get', $token)->json();
    }

    /**
     * @param $token
     * @return array|mixed
     */
    public function getSingleDrafts($draftId, $token): mixed
    {
        return $this->request("/drafts/{$draftId}", 'get', $token)->json();
    }

    /**
     * @param $draftId
     * @param $token
     * @return array|mixed
     */
    public function deleteDrafts($draftId, $token): mixed
    {
        return $this->request("/drafts/{$draftId}", 'delete', $token)->json();
    }

    /**
     * Vanilla Forum Tags Methods
     */

    /**
     * @param $token
     * @return array|mixed
     */
    public function getAllTags($token): mixed
    {
        return $this->request('/tags', 'get', $token)->json();
    }

    /**
     * @param $tagID
     * @param $token
     * @return array|mixed
     */
    public function getTag($tagID, $token): mixed
    {
        return $this->request("/tags/{$tagID}", 'get', $token)->json();
    }

    /**
     * @param $email
     * @param $password
     * @return array|mixed
     */
    public function accessToken($email, $password): mixed
    {
        return Http::post(env('VANILLA_FORUM_TOKEN_URL'), [
            'email' => $email,
            'password' => $password
        ])->json();
    }

    /**
     * @param $email
     * @param $password
     * @return Response
     */
    public function accessTokenRaw($email, $password): Response
    {
        return Http::post(env('VANILLA_FORUM_TOKEN_URL'), [
            'email' => $email,
            'password' => $password
        ]);
    }

    /**
     * @param $name
     * @param $token
     * @return array|mixed
     */
    public function getUserByName($name, $token): mixed
    {
        return $this->request(
            '/users/by-names?name=' . $name,
            'get',
            $token
        )->json();
    }

    /**
     * @param $useName
     * @param $pass
     * @param $name
     * @param $token
     * @return array|mixed
     */
    public function createUser($useName, $pass, $name, $token): mixed
    {
        return $this->request('/users', 'post', $token, [
            'bypassSpam' => false,
            'email' => $useName,
            'emailConfirmed' => true,
            'name' => $name,
            'password' => $pass,
            'roleID' => [8]
        ])->json();
    }

    public function ResetDiscussionTag($token, $discussionId)
    {
        return $this->request(
            '/discussions/' . $discussionId . '/tags?',
            'PUT',
            $token
        )->json();
    }

    public function getTagByDiscussionId($token, $discussionId)
    {
        return $this->request(
            '/discussions/' . $discussionId . '/tags',
            'POST',
            $token
        )->json();
    }
}
