<?php

namespace Modules\EmailTemplate\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Modules\EmailTemplate\Http\Requests\StoreEmailTemplateRequest;
use Modules\EmailTemplate\Http\Requests\UpdateEmailTemplateRequest;
use Modules\EmailTemplate\Http\Resources\EmailTemplateResource;
use Modules\EmailTemplate\Repositories\Interfaces\EmailTemplateRepositoryInterface;
use Modules\Role\Repositories\Interfaces\RoleRepositoryInterface;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Throwable;

class EmailTemplateController extends Controller
{
    private UserRepositoryInterface $userRepo;
    private StudentRepositoryInterface $studentRepo;
    private RoleRepositoryInterface $roleRepo;
    private EmailTemplateRepositoryInterface $emailTemplateRepo;

    public function __construct(
        UserRepositoryInterface $userRepo,
        StudentRepositoryInterface $studentRepo,
        RoleRepositoryInterface $roleRepo,
        EmailTemplateRepositoryInterface $emailTemplateRepo
    ) {
        $this->userRepo = $userRepo;
        $this->studentRepo = $studentRepo;
        $this->roleRepo = $roleRepo;
        $this->emailTemplateRepo = $emailTemplateRepo;
    }

    /**
     * @return JsonResponse
     */
    public function show(): JsonResponse
    {
        $roleId = auth()->user()?->roles[0]->id;
        $emailTemplate = $this->emailTemplateRepo->EmailTemplateOfARole(
            $roleId
        );
        return apiResponse([
            'emailTemplate' => EmailTemplateResource::make($emailTemplate)
        ]);
    }

    /**
     * @param StoreEmailTemplateRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreEmailTemplateRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            $emailTemplate = new EmailTemplate([
                'email_type' => $request->type,
                'mail_template' => $request->mail_template,
                'status' => $request->status,
                'created_by' => auth()->user()->id
            ]);

            if ($request->model_type === EmailTemplate::MODEL_TYPE_ADMIN) {
                $model = $this->userRepo->findById($request->model_id);
            } elseif (
                $request->model_type === EmailTemplate::MODEL_TYPE_STUDENT
            ) {
                $model = $this->studentRepo->findById($request->model_id);
            } else {
                $model = $this->roleRepo->findById($request->model_id);
            }

            $model?->emailTemplate()->save($emailTemplate);
        });

        return apiResponse([], 'Email Template created successfully');
    }

    /**
     * @param UpdateEmailTemplateRequest $request
     * @param EmailTemplate $emailTemplate
     * @return JsonResponse
     */
    public function update(
        UpdateEmailTemplateRequest $request,
        EmailTemplate $emailTemplate
    ): JsonResponse {
        $emailTemplate->update([
            'mail_template' => $request->mail_template,
            'updated_by' => auth()->user()->id
        ]);
        return apiResponse(
            ['email_template' => $emailTemplate->fresh()],
            'Email Template updated successfully'
        );
    }
}
