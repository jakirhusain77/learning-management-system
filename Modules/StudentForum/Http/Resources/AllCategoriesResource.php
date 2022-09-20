<?php

namespace Modules\StudentForum\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Forum\Http\Traits\VanillaForumTrait;

class AllCategoriesResource extends JsonResource
{
    use VanillaForumTrait;

    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'categoryID' => $this['categoryID'],
            'name' => $this['name'],
            'description' => $this['description'],
            'parentCategoryID' => $this['parentCategoryID'],
            'displayAs' => $this['displayAs'],
            'dateInserted' => $this['dateInserted'],
            'iconUrl' => $this['iconUrl'],
            'bannerUrl' => $this['bannerUrl'],
            'countCategories' => $this['countCategories'],
            'countDiscussions' => $this['countDiscussions']
        ];
    }
}
