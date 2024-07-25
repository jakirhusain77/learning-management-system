<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\StudentBookACall\Database\factories\TeamFactory;

class Team extends Model
{
    use HasFactory;

    public const ACTIVE = 1;
    public const DELETE = 2;
    public const PERSONALMEETING = 4;



     protected $fillable = [
        'title',
        'team_id',
        'team_members',
        'type',
        'slug',
        'organizationId',
        'description'
    ];

    protected $casts = [
        'team_members' => 'array',
    ];

    public function meetings()
    {
        return $this->hasMany(BookACallMeeting::class, 'team_id');
    }
}
