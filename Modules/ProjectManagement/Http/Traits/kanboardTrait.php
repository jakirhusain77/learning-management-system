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
        )->post(env('KANBOARD_URL'), $params);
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
     * @param array $params
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function updateUser(array $params): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'updateUser',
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
     * @param $userId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getUser($userId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getUser',
            'id' => time(),
            'params' => ['user_id' => $userId]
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
    public function getAllUsers(): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getAllUsers',
            'id' => time()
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
     * @param $groupId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getGroupMembers($groupId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getGroupMembers',
            'id' => time(),
            'params' => [$groupId]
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
     * @param $projectId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getAllCategories($projectId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getAllCategories',
            'id' => time(),
            'params' => ['project_id' => $projectId]
        ];

        $response = $this->post($reqData);

        if ($response->failed()) {
            $response->throw()->json();
        }

        return $response;
    }

    public function getCategory($params = [])
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getCategory',
            'id' => time(),
            'params' => $params
        ];
        $response = $this->post($reqData);

        return $response;
    }

    public function getProject($params = [])
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getProjectById',
            'id' => time(),
            'params' => $params
        ];
        $response = $this->post($reqData);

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
     * Project Columns Methods
     */
    /**
     * @param $projectId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getColumn($columnId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getColumn',
            'id' => time(),
            'params' => [$columnId]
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

    /**
     * Project Tasks Methods
     */

    /**
     * @param $projectId
     * @param $query
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getAllTasks($projectId, $query): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'searchTasks',
            'id' => time(),
            'params' => [
                'project_id' => $projectId,
                'query' => $query
            ]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $data
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function createTask($data): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'createTask',
            'id' => time(),
            'params' => [
                'title' => $data['name'],
                'project_id' => $data['project_id'],
                'owner_id' => $data['owner_id'],
                'creator_id' => $data['creator_id'],
                'date_due' => $data['end_date'],
                'date_started' => $data['start_date'] ?? null,
                'description' => $data['description'] ?? null,
                'category_id' => $data['category_id'],
                'column_id' => $data['column_id'],
                'time_estimated' => $data['time_estimate']
            ]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $task_id
     * @param $name
     * @param $description
     * @param $category_id
     * @param $time_estimated
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function updateTask(
        $task_id,
        $name,
        $description,
        $category_id,
        $time_estimated
    ): PromiseInterface|Response {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'updateTask',
            'id' => time(),
            'params' => [
                'id' => $task_id,
                'title' => $name,
                'description' => $description,
                'category_id' => $category_id,
                'time_estimated' => $time_estimated
            ]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $taskId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getTask($taskId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getTask',
            'id' => time(),
            'params' => [
                'task_id' => $taskId
            ]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $taskId
     * @param $projectId
     * @param $columnId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function moveTaskPosition(
        $taskId,
        $projectId,
        $columnId
    ): PromiseInterface|Response {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'moveTaskPosition',
            'id' => time(),
            'params' => [
                'project_id' => $projectId,
                'task_id' => $taskId,
                'column_id' => $columnId,
                'position' => 1,
                'swimlane_id' => $projectId
            ]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * Task file Methode
     */

    /**
     * @param $projectId
     * @param $taskId
     * @param $fileName
     * @param $fileContent
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function createTaskFile(
        $projectId,
        $taskId,
        $fileName,
        $fileContent
    ): PromiseInterface|Response {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'createTaskFile',
            'id' => time(),
            'params' => [$projectId, $taskId, $fileName, $fileContent]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $taskId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getAllTaskFiles($taskId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getAllTaskFiles',
            'id' => time(),
            'params' => ['task_id' => $taskId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $taskId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getTaskFile($taskId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getTaskFile',
            'id' => time(),
            'params' => [$taskId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $taskId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function removeAllTaskFiles($taskId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'removeAllTaskFiles',
            'id' => time(),
            'params' => ['task_id' => $taskId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $fileId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function removeTaskFile($fileId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'removeTaskFile',
            'id' => time(),
            'params' => [$fileId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $fileId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function downloadTaskFile($fileId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'downloadTaskFile',
            'id' => time(),
            'params' => [$fileId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * Comments file Methode
     */

    /**
     * @param $taskId
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function getAllComments($taskId): PromiseInterface|Response
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'getAllComments',
            'id' => time(),
            'params' => ['task_id' => $taskId]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    /**
     * @param $taskId
     * @param $userId
     * @param $content
     * @return PromiseInterface|Response
     * @throws RequestException
     */
    public function createComment(
        $taskId,
        $userId,
        $content
    ): PromiseInterface|Response {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'createComment',
            'id' => time(),
            'params' => [
                'task_id' => $taskId,
                'user_id' => $userId,
                'content' => $content
            ]
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }

    public function isGroupMember($params = [])
    {
        $reqData = [
            'jsonrpc' => '2.0',
            'method' => 'isGroupMember',
            'id' => time(),
            'params' => $params
        ];
        $response = $this->post($reqData);
        if ($response->failed()) {
            $response->throw()->json();
        }
        return $response;
    }
}
