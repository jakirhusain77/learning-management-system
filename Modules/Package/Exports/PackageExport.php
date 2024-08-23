<?php

namespace Modules\Package\Exports;

use Modules\Package\Entities\Package;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Modules\Package\Entities\Package as EntitiesPackage;
use Illuminate\Database\Eloquent\Builder;

class PackageExport implements FromCollection, WithCustomCsvSettings, WithHeadings
{
    public function getCsvSettings(): array
    {
        return [
            'delimiter' => ','
        ];
    }

   

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return EntitiesPackage::query()
        ->when(
            !is_null(request('search')),
            fn (Builder $builder) => $builder->where(function ($query) {
                $query
                    ->where(
                        'Package',
                        'name',
                        'LIKE',
                        '%' . request('search') . '%'
                    );
                   
            })
        )
        ->get();
       
    }
    
    public function headings(): array
    {
        return ["package Name", "Packege id"];
    }
    
}
