<?php

namespace Modules\StudentFrontendEnrollment\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentFrontendEnrollment\Http\Resources\NotificationResource;
use Modules\StudentFrontendEnrollment\Http\Traits\NotificationTrait;

class NotificationController extends Controller
{
    use NotificationTrait;

    public function index()
    {
        return NotificationResource::collection( 
            $this->getNotification()
        );
    }

    public function latest_five()
    {
        // return NotificationResource::collection( 
        //     $this->getLatestFive()
        // );
        return $this->getLatestFive();
    }
}