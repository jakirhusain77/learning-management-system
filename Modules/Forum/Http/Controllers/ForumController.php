<?php

namespace Modules\Forum\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Forum\Http\Traits\VanillaForumTrait;

class ForumController extends Controller
{
    use VanillaForumTrait;

    public function listUsers()
    {
        return $this->users();
    }
}
