<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

Route::post('packageStudentUpdate', function (Request $request) {

    $returnvalue = Artisan::call('package:PackageStudentUpdateEnrollment', [
        'student_id' => $request->student_id,
        'package_id' => $request->package_id,
    ]);
    return $returnvalue;
    //return $output = Artisan::output();
});
