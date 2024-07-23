<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\StudentBookACall\Database\factories\TeamFactory;

class Team extends Model
{
    use HasFactory;


    // protected static function newFactory()
    // {
    //     return TeamFactory::new();
    // }

     protected $fillable = [
        'title',
        'team_id',
        'team_members',
        'type'
    ];

    protected $casts = [
        'team_members' => 'json',
    ];

    public function meetings()
    {
        return $this->hasMany(BookACallMeeting::class, 'team_id');
    }
}
