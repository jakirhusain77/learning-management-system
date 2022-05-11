<?php

namespace Modules\ProjectManagement\Http\Traits;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

trait kanboardTrait
{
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
     * Project Methods
     */

    public function post(array $params)
    {
        return Http::withBasicAuth(
            env('KANBOARD_USERNAME'),
            env('KANBOARD_SECRET')
        )->post('http://kanboard.lawsikho.in/jsonrpc.php', $params);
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
     * User Methods
     */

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
     * Group Methods
     */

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
     * Project Permission Methods
     */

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
     * Category Methods
     */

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
     * Group Members Methods
     */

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

    /**
     * Project Columns Methods
     */
    /**
     * @param $projectId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getColumns($projectId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getColumns',
            'id' => time(),
            'params' => [$projectId]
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
    public function addColumn($name, $projectId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'addColumn',
            'id' => time(),
            'params' => [$projectId, $name]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $name
     * @param $columnId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function updateColumn($name, $columnId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'updateColumn',
            'id' => time(),
            'params' => [$columnId, $name]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $projectId
     * @param $columnId
     * @param $position
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function changeColumnPosition(
        $projectId,
        $columnId,
        $position
    ): PromiseInterface|Response {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'changeColumnPosition',
            'id' => time(),
            'params' => [$projectId, $columnId, $position]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $columnId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function removeColumn($columnId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'removeColumn',
            'id' => time(),
            'params' => [$columnId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }
}
