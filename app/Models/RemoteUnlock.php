<?php

namespace App\Models;

use App\Support\DoorDevice;
use Database\Factories\RemoteUnlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Perintah buka pintu dari dashboard. Baris ini sekaligus jejak siapa yang membuka.
 */
#[Fillable(['door_id', 'user_id', 'requested_at', 'delivered_at'])]
class RemoteUnlock extends Model
{
    public $timestamps = false;

    /** @use HasFactory<RemoteUnlockFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function door(): BelongsTo
    {
        return $this->belongsTo(Door::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Perintah yang belum diambil ESP32 dan belum melewati masa berlakunya.
     *
     * @param  Builder<RemoteUnlock>  $query
     */
    #[Scope]
    protected function pending(Builder $query, Door $door): void
    {
        $query->where('door_id', $door->id)
            ->whereNull('delivered_at')
            ->where('requested_at', '>=', now()->subSeconds(DoorDevice::OPEN_REQUEST_TTL_SECONDS));
    }
}
