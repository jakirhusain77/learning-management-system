<?php

namespace Modules\Course\Exports;

use Modules\Course\Entities\Course;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Modules\Course\Jobs\SendCourseCSVEmail;

class CourseExport implements FromCollection, WithCustomCsvSettings, WithHeadings
{
    public $csvData = [];

    public function __construct($data)
    {
        $this->csvData = $data;
    }

    public function getCsvSettings(): array
    {
        return [
            'delimiter' => ','
        ];
    }

    public function headings(): array
    {
        return [];
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $results = [];
        if (count($this->csvData) > 0) {
            $results =  $this->csvData;
        }
        return $results;
    }
}
