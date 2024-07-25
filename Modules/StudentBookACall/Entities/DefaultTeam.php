<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DefaultTeam extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'userId',
        'subject_type',
        'subject_ids'
   ];


}
