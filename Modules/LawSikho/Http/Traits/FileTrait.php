<?php

namespace Modules\LawSikho\Http\Traits;

use DB;
use Hash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Log;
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
use Illuminate\Support\Facades\Storage;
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
            $fileName = rand(10000, 50000) . '_' . time() . '.' . $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs('uploads/students/photo/', $fileName, 's3');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $data['file_path'] = Storage::disk('s3')->url("uploads/students/photo/{$fileName}");
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = asset(
                'storage/uploads/student/photo/' . $fileName
            );
            $data['full_path'] = Storage::disk('s3')->url("uploads/students/photo/{$fileName}");
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;
        }
        Log::info('from sultanul: ' . $data['full_path']);
        return $data;
    }

    public function store_id_proof(StoreIDRequest $request)
    {
        if($_FILES['id']['name'] != ''){
            $file = $request->file('id');
            $fileName = rand(10000, 50000) . '_' . time() . '.' . $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs('uploads/students/id/', $fileName, 's3');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $data['file_path'] = Storage::disk('s3')->url("uploads/students/id/{$fileName}");
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = Storage::disk('s3')->url("uploads/students/id/{$fileName}");
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;
        }
        Log::info('from sultanul: ' . $data['full_path']);
        return $data;
    }

    public function store_cv(StoreCVRequest $request)
    {
        $data = null;
        if($request->file('cv')){
            if($_FILES['cv']['name'] != ''){
                $file = $request->file('cv');
                $fileName = rand(10000, 50000) . '_' . time() . '.' . $file->extension();
                $type = $file->getClientMimeType();
                $size = $file->getSize();
    
                $file->storeAs('uploads/students/cv/', $fileName, 's3');
    
                $data['client_name'] = $file->getClientOriginalName();
                $data['file_ext'] = $file->getClientOriginalExtension();
                $data['file_name'] = $fileName;
                $data['file_path'] = Storage::disk('s3')->url("uploads/students/cv/{$fileName}");
                $data['file_size'] = $file->getSize();
                $data['file_type'] = $file->getClientMimeType();
                $data['full_path'] = Storage::disk('s3')->url("uploads/students/cv/{$fileName}");
                $data['orig_name'] = $file->getClientOriginalName();
    
                $data['raw_name'] = $fileName;
            }
        }
        // Log::info('from sultanul: ' . $data['full_path']);
        return $data;
    }
}
