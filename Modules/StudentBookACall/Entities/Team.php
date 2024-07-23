<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\StudentBookACall\Database\factories\TeamFactory;

class Team extends Model
{
    use HasFactory;

    public const ACTIVE = 1;
    // protected static function newFactory()
    // {
    //     return TeamFactory::new();
    // }

     protected $fillable = [
        'title',
        'team_id',
        'team_members',
        'type',
        'slug'
    ];

    protected $casts = [
        'team_members' => 'json',
    ];

    public function meetings()
    {
        return $this->hasMany(BookACallMeeting::class, 'team_id');
    }
}
