<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An app install's Firebase Cloud Messaging token (see the migration). */
class PushToken extends Model
{
    protected $fillable = ['user_id', 'token', 'platform', 'allowed', 'locale', 'app_version', 'last_sent_at'];

    protected $casts = ['allowed' => 'boolean', 'last_sent_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
