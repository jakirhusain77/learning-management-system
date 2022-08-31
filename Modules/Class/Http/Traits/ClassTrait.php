<?php

namespace Modules\Class\Http\Traits;

use DateTime;
use DateTimeZone;
use Exception;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ZoomUsers;
use Modules\Class\Exports\ClassDetailsExport;
use Modules\Class\Exports\ClassExport;
use Modules\Class\Jobs\ClassCSVDownload;
use Modules\Class\Jobs\ClassCSVExportStarted;
use Modules\Class\Jobs\SyncClassParticipants;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;
use Modules\Class\Jobs\ClassDetailsCSVExportStarted;
use Modules\Class\Jobs\ClassDetailsCSVDownload;
use Modules\Package\Entities\Package;
use Zoom;

trait ClassTrait
{
    private ClassRepositoryInterface $classRepo;

    private Excel $excel;

    public function __construct(
        ClassRepositoryInterface $classRepo,
        Excel                    $excel
    )
    {
        $this->classRepo = $classRepo;
        $this->excel = $excel;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->classRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->classRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->class_start,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->classRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->class_start,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    /**
     * @param $rows
     * @param $class_id
     * @param $date
     * @return array
     */
    public function calculateRangeForCursorForShowMethod($rows, $class_id, $date): array
    {
        $totalRecordsCount = $this->classRepo->classDetailsWithOutPaginationCount($class_id, $date);
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->classRepo->classDetailsCountWithNextPageCursor(
                    $cursor->id,
                    $class_id, $date
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->classRepo->classDetailsCountWithPreviousPageCursor(
                $cursor->id,
                $class_id, $date
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    public function getZoomUser()
    {
        $zoom_users = $this->classRepo->getZoomUsers();
        $response_array = [];
        foreach ($zoom_users as $value) {
            array_push($response_array, [
                'id' => $value->id,
                'first_name' => $value->first_name . " (" . $value->email . ")", // email had to concate with the first_name key due to reduce complexity for the frontend team
                'last_name' => $value->last_name,
                'email' => $value->email
            ]);
        }
        return $response_array;
    }

    /** this function needs to be done later after creating job */
    public function manualSync($id)
    {
        if (!$classOccurrenceDate = ClassOccurranceDate::query()->find($id)) {
            return apiResponse([], 'Class Occurrence Date Not Found', 'error', 404);
        }
        $classOccurrenceDate->zoom_sync = ClassOccurranceDate::RUNNING;
        $classOccurrenceDate->save();

        SyncClassParticipants::dispatch($classOccurrenceDate);

        $editClassOccurrenceDate = ClassOccurranceDate::query()->find($id);
        $editClassOccurrenceDate->manual_sync = 1;
        $editClassOccurrenceDate->save();

        return apiResponse([], 'Class participants syncing started', 200);
    }

    public function syncUser()
    {
        $user = Zoom::user()->all();
        $ids = [];
        foreach ($user as $val) {
            $check = $this->classRepo->checkZoomUsers($val->email);
            if ($check == 0) {
                $ids[] = $val->id;
                $zoomUser = new ZoomUsers();
                $zoomUser->first_name = $val->first_name;
                $zoomUser->last_name = $val->last_name;
                $zoomUser->email = $val->email;
                $zoomUser->user_id = $val->id;
                $zoomUser->status = ZoomUsers::ACTIVE;
                $zoomUser->pmi = $val->pmi;
                $zoomUser->save();
            }
        }

        return apiResponse([], 'Zoom users Synced Successfully', 200);
    }

    public function export()
    {
        $filename =
            'class-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Class';
        $data['subject1'] = 'Class CSV Export Started';
        $data['subject2'] = 'Class CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url("exports/tmp/classes/{$filename}");

        ClassCSVExportStarted::dispatch($data, auth()->user());

        $this->excel
            ->queue(
                new ClassExport(),
                "exports/tmp/classes/{$filename}",
                's3'
            )
            ->chain([
                new ClassCSVDownload(
                    request()?->user(),
                    $data
                )
            ]);
        return apiResponse('', 'Class Csv file exporting started', 'success');
    }

    /**
     * @param Classes $class
     * @return array
     */
    public function getOccurrenceDate(Classes $class): array
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        $dates = ClassOccurranceDate::query()
            ->where('class_id', $class->id)
            ->offset($offset)
            ->limit($limit)
            ->get('class_start')
            ->toArray();
        $response = [];
        foreach ($dates as $key => $val) {
            $response[$key]['key'] = $val['class_start'];
            $response[$key]['value'] = date('d-m-Y', strtotime($val['class_start']));
        }

        $occurance_count = ClassOccurranceDate::query()
            ->where('class_id', $class->id)
            ->count();

        return [
            'data' => $response,
            'meta' => [
                'total' => $occurance_count
            ]
        ];
    }

    /**
     * @param Classes $class
     */
    public function exportDetails(Classes $class)
    {
        $filename = 'class_details-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Class Details';
        $data['subject1'] = 'Class Details CSV Export Started';
        $data['subject2'] = 'Class Details CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url(
            "exports/tmp/classes/class_details/{$filename}"
        );

        ClassDetailsCSVExportStarted::dispatch($data, auth()->user());


        if (request('date')) {
            // $occurrenceData = ClassOccurranceDate::query()
            //                     ->where('class_id',$class->id)
            //                     ->where('class_start',date('Y-m-d H:i:s',strtotime(request('date'))))
            //                     ->first('id')
            //                     ->toArray();
            // return $this->excel->download(
            //     new ClassDetailsExport($this->classRepo, $class->id, date('Y-m-d H:i:s', strtotime(request('date')))),
            //     'Class_details.csv',
            //     Excel::CSV
            // );
            $this->excel
                ->queue(
                    new ClassDetailsExport($this->classRepo, $class->id, date('Y-m-d H:i:s', strtotime(request('date')))),
                    "exports/tmp/classes/class_details/{$filename}",
                    's3'
                )
                ->chain([new ClassDetailsCSVDownload(request()?->user(), $data)]);
            return apiResponse(
                '',
                'Class Details Csv file exporting started',
                'success'
            );
        }

        $occurrenceData = $class->classOccurranceDate()->get()->toArray();

        // return $this->excel->download(
        //     new ClassDetailsExport($this->classRepo, $class->id, $occurrenceData[0]['class_start']),
        //     'Class_details.csv',
        //     Excel::CSV
        // );
        $this->excel
            ->queue(
                new ClassDetailsExport($this->classRepo, $class->id, $occurrenceData[0]['class_start']),
                "exports/tmp/classes/class_details/{$filename}",
                's3'
            )
            ->chain([new ClassDetailsCSVDownload(request()?->user(), $data)]);
        return apiResponse(
            '',
            'Class Details Csv file exporting started',
            'success'
        );
    }

    public function getPackage($package)
    {
        $packages = $package->map(function ($pac) {
            $package = Package::where('id', $pac->package_id)->first();

            return [
                'id' => $package->id,
                'name' => $package->name
            ];
        });

        return $packages;
    }

    private function __IsttoUtcZoomTimeFormat(string $dateTime)
    {
        try {
            date_default_timezone_set('Asia/Kolkata');
            $date = new DateTime($dateTime);

            $date->setTimezone(new DateTimeZone('UTC'));

            return $date->format('Y-m-d\TG:i:s\Z');
        } catch (Exception $e) {
            return '';
        }
    }

    private function __toISTFormat(string $dateTime)
    {
        date_default_timezone_set('Asia/Calcutta');

        return date('Y-m-d H:i:s', strtotime($dateTime));
    }
}
