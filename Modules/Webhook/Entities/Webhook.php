<?php

namespace Modules\Webhook\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Webhook extends Model
{
    use HasFactory;

    protected $fillable = ['webhook_url', 'webhook_name', 'webhook_secret',
     'event_id', 'status', 'failure_count', 'app_name', 'created_by', 'updated_by'];

    public const ACTIVE = 1;
    
    protected static function newFactory()
    {
        return \Modules\Webhook\Database\factories\WebhookFactory::new();
    }
}
