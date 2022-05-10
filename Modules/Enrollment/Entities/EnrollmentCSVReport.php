<?php

namespace Modules\Enrollment\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Enrollment\Database\factories\EnrollmentCSVReportFactory;

class EnrollmentCSVReport extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'enrollment_csv_report';
    
    protected static function newFactory()
    {
        return EnrollmentCSVReportFactory::new();
    }

     /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
