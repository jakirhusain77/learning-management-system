<?php

namespace Modules\Forum\Http\Traits;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

trait VanillaForumTrait
{
    /**
     * @param $url
     * @param $method
     * @param array $data
     * @return PromiseInterface|Response
     */
    public function request(
        $url,
        $method,
        array $data = []
    ): PromiseInterface|Response {
        if ($method === 'get') {
            return Http::withToken(env('VANILLA_ADMIN_TOKEN'))->get(
                env('VANILLA_FORUM_URL') . $url
            );
        }
        return Http::withToken(env('VANILLA_ADMIN_TOKEN'))->post(
            env('VANILLA_FORUM_URL') . $url,
            $data
        );
    }

    public function users()
    {
        return $this->request('/users', 'get')->json();
    }

    public function getUser()
    {
        return $this->request('/users/8', 'get')->json();
    }
}
