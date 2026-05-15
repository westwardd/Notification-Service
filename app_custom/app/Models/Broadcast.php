<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Broadcast extends Model
{
    protected $fillable = [
        'channel',
        'message',
        'priority',
        'idempotency_key',
    ];

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
