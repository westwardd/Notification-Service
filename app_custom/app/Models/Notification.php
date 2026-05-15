<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notification extends Model
{
    protected $fillable = [
        'broadcast_id',
        'subscriber_id',
        'channel',
        'message',
        'priority',
        'status',
        'provider_message_id',
        'attempts',
    ];

    protected $casts = [
        'attempts' => 'integer',
    ];

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(NotificationStatus::class);
    }
}
