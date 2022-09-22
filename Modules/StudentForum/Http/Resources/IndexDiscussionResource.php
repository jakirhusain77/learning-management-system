<?php

namespace Modules\StudentForum\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Forum\Http\Traits\VanillaForumTrait;

class IndexDiscussionResource extends JsonResource
{
    use VanillaForumTrait;

    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'discussionID' => $this['discussionID'],
            'type' => $this['type'],
            'name' => $this['name'],
            'body' => $this['body'],
            'categoryID' => $this['categoryID'],
            'catName' => $this['category']['name'] ?? null,
            'bookmarked' => $this['bookmarked'],
            'countComments' => $this['countComments'],
            'dateInserted' => $this['dateInserted'],
            'insertUser' => [
                'name' => $this['insertUser']['name'],
                'userID' => $this['insertUser']['userID']
            ]
        ];
    }
}
