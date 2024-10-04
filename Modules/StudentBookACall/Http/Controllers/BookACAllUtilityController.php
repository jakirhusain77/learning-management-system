<?php

namespace Modules\StudentBookACall\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Modules\StudentBookACall\Jobs\ImportUsersFromCsv;
use Modules\User\Repositories\Interfaces\UserEmailRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use Modules\User\Repositories\Interfaces\JobRoleMappingRepositoryInterface;

class BookACAllUtilityController extends Controller
{
    protected UserRepositoryInterface $userRepository;
    protected JobRoleMappingRepositoryInterface $userJobRoleMapRepo;
    protected UserEmailRepositoryInterface $userEmailRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        JobRoleMappingRepositoryInterface $userJobRoleMapRepo,
        UserEmailRepositoryInterface $userEmailRepository
    ) {
        $this->userRepository = $userRepository;
        $this->userJobRoleMapRepo = $userJobRoleMapRepo;
        $this->userEmailRepository = $userEmailRepository;
    }

    public function importUserCsv(Request $request)
    {
        // Validate if file exists
        $file = $request->file('csv_file');
        if (!$file) {
            return response()->json(['error' => 'No CSV file uploaded.'], 400);
        }

        // Open and read the CSV file
        $csvData = array_map('str_getcsv', file($file->getRealPath()));
        $headers = array_shift($csvData); // Remove and get the CSV headers

        // Process CSV data into associative arrays
        $csvData = array_map(function ($row) use ($headers) {
            return array_combine($headers, $row);
        }, $csvData);

        // Dispatch the job
        ImportUsersFromCsv::dispatch($csvData, $this->userRepository, $this->userJobRoleMapRepo, $this->userEmailRepository);

        return response()->json(['message' => 'User import started successfully.'], 200);
    }
}
