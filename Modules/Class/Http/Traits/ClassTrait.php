<?php

namespace Modules\Class\Http\Traits;

use DateTime;
use DateTimeZone;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ZoomUsers;
use Modules\Class\Exports\ClassDetailsExport;
use Modules\Class\Exports\ClassExport;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;

trait ClassTrait
{
    private ClassRepositoryInterface $classRepo;
    private Excel $excel;

    public function __construct(
        ClassRepositoryInterface $classRepo,
        Excel $excel
    ) {
        $this->classRepo = $classRepo;
        $this->excel = $excel;
    }

    public function syncUser()
    {
        $user = \Zoom::user()->all();
        $ids = [];
        foreach($user as $val){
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
      
   public function testing()
   {
    $meeting = \Zoom::meeting();
    $data = $meeting->find(93047738257);
    dd($data);
   }

   public function export()
    {        
        return $this->excel->download(
            new ClassExport($this->classRepo),
            'Class.csv',
            Excel::CSV
          );
    }

    /**
     * @param Classes $class
     */
    public function exportDetails(Classes $class)
    {  
        $data = $class->classOccurranceDate()->get()->toArray();
        return $this->excel->download(
            new ClassDetailsExport($this->classRepo,$class->id,$data[0]['class_start']),
            'Class_details.csv',
            Excel::CSV
          );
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

    private function __toZoomTimeFormat(string $dateTime)
    {
        try {
            $date = new DateTime($dateTime);
            return $date->format('Y-m-d\TH:i:s');
        } catch (Exception $e) {
            return '';
        }
    }
  
}
