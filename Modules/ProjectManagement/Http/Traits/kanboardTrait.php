<?php

namespace Modules\ProjectManagement\Http\Traits;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

trait kanboardTrait
{
    public function post(array $params)
    {
        return Http::withBasicAuth(
            env('KANBOARD_USERNAME'),
            env('KANBOARD_SECRET')
        )->post('http://kanboard.lawsikho.in/jsonrpc.php', $params);
    }

    /**
     * @param $name
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function createProject($name): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'createProject',
            'id' => time(),
            'params' => ['name' => $name]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $name
     * @param $projectId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function updateProject($name, $projectId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'updateProject',
            'id' => time(),
            'params' => ['project_id' => $projectId, 'name' => $name]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param array $params
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function createUser(array $params): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'createUser',
            'id' => time(),
            'params' => $params
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param string $name
     * @param string $id
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function createGroup(
        string $name,
        string $id
    ): PromiseInterface|Response {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'createGroup',
            'id' => time(),
            'params' => [$name, $id]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getAllGroups(): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getAllGroups',
            'id' => time()
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $projectId
     * @param $groupId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function addProjectGroup(
        $projectId,
        $groupId
    ): PromiseInterface|Response {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'addProjectGroup',
            'id' => time(),
            'params' => [$projectId, $groupId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $name
     * @param $projectId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function createCategory($name, $projectId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'createCategory',
            'id' => time(),
            'params' => ['name' => $name, 'project_id' => $projectId]
        ];

        $response = $this->post($reqData);

        if ($response->failed()) {
            $response->throw()->json();
        }

        return $response;
    }

    /**
     * @param $groupId
     * @param $userId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function addGroupMember($groupId, $userId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'addGroupMember',
            'id' => time(),
            'params' => [$groupId, $userId]
        ];

        $response = $this->post($reqData);

        if ($response->failed()) {
            $response->throw()->json();
        }

        return $response;
    }
}
