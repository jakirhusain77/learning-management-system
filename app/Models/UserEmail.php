<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserEmail extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_SKILLARBITRAGE = 'skillarbitra.ge';
    public const TYPE_LAWSIKHO = 'lawsikho.in';
    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
