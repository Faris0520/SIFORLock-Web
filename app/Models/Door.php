<?php

namespace App\Models;

use Database\Factories\DoorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'location', 'unlock_seconds', 'is_active', 'last_sync_at'])]
class Door extends Model
{
    public const UPDATED_AT = null;

    /** @use HasFactory<DoorFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unlock_seconds' => 'integer',
            'is_active' => 'boolean',
            'last_sync_at' => 'datetime',
        ];
    }

    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'door_access');
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(AccessLog::class);
    }

    public function needsAttention(): bool
    {
        if ($this->last_sync_at === null) {
            return true;
        }

        return $this->last_sync_at->lt(now()->subHours(48));
    }
}
