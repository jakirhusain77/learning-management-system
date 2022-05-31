<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Mail;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\LawSikho\Http\Requests\StoreCVRequest;
use Modules\LawSikho\Http\Requests\StoreIDRequest;
use Modules\LawSikho\Http\Requests\StorePhotoRequest;
use Modules\LawSikho\Http\Requests\StoreStudentRequest;
use Modules\LawSikho\Http\Resources\StudentResource;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use Str;
use Throwable;

trait FileTrait
{
    public function store_photo(StorePhotoRequest $request)
    {
        if($_FILES['photo']['name'] != ''){
            $file = $request->file('photo');
            $fileName = 1 . '_' . time() . '.' . $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs('uploads/student/1/photo/', $fileName, 'public');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $data['file_path'] = asset('storage/uploads/student/1/photo/');
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = asset(
                'storage/uploads/student/1/photo/' . $fileName
            );
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;
        }
        return $data;
    }

    public function store_id_proof(StoreIDRequest $request)
    {
        if($_FILES['id']['name'] != ''){
            $file = $request->file('id');
            $fileName = 1 . '_' . time() . '.' . $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs('uploads/student/1/id/', $fileName, 'public');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $data['file_path'] = asset('storage/uploads/student/1/id/');
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = asset(
                'storage/uploads/student/1/id/' . $fileName
            );
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;
        }
        return $data;
    }

    public function store_cv(StoreCVRequest $request)
    {
        if($_FILES['cv']['name'] != ''){
            $file = $request->file('cv');
            $fileName = 1 . '_' . time() . '.' . $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs('uploads/student/1/cv/', $fileName, 'public');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $data['file_path'] = asset('storage/uploads/student/1/cv/');
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = asset(
                'storage/uploads/student/1/cv/' . $fileName
            );
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;
        }
        return $data;
    }
}
