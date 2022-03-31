<?php

namespace Modules\Country\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Country\Database\factories\CountryFactory;

class Country extends Model
{
    use HasFactory;

    public $timestamps = false;
    protected $guarded = [];

    protected static function newFactory()
    {
        return CountryFactory::new();
    }

    /**
     * @return HasMany
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
