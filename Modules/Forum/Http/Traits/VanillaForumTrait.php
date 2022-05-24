<?php

namespace Modules\Forum\Http\Traits;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

trait VanillaForumTrait
{
    public function users()
    {
        return $this->request('/users', 'get')->json();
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

        return Http::withToken($token)->post(
            env('VANILLA_FORUM_URL') . $url,
            $data
        );
    }

    public function getMe($token)
    {
        return $this->request('/users/me', 'get', $token)->json();
    }

    public function getAllDiscussions($url, $token)
    {
        return $this->request($url, 'get', $token)->json();
    }

    public function accessToken($email, $password)
    {
        return Http::post('http://172.105.51.246/plugin/apitoken', [
            'email' => $email,
            'password' => $password
        ])->json();
    }
}
