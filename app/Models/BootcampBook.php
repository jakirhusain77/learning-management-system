<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BootcampBook extends Model
{
    use HasFactory;

    public const SEND_ABLE = 1;
    public const NOT_SEND_ABLE = 0;
}
