<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'endpoint_hash', 'endpoint', 'public_key', 'auth_token', 'content_encoding', 'device_name', 'last_used_at'])]
#[Hidden(['endpoint_hash', 'endpoint', 'public_key', 'auth_token'])]
class PushSubscription extends Model
{
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Device details safe to expose back to the owning user.
     *
     * @return array{id: int, device_name: string, endpoint: string, created_at: string|null}
     */
    public function toDeviceArray(): array
    {
        return [
            'id' => $this->id,
            'device_name' => $this->device_name ?: 'Browser',
            'endpoint' => $this->endpoint,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
