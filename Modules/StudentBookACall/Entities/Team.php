<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\StudentBookACall\Database\factories\TeamFactory;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [];

    // protected static function newFactory()
    // {
    //     return TeamFactory::new();
    // }

    public function meetings()
    {
        return $this->hasMany(BookACallMeeting::class, 'team_id');
    }
}
