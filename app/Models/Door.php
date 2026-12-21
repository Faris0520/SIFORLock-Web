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

    public function remoteUnlocks(): HasMany
    {
        return $this->hasMany(RemoteUnlock::class);
    }

    /**
     * UID yang boleh membuka pintu ini. Pintu nonaktif tidak punya UID yang diizinkan.
     *
     * @return list<string>
     */
    public function allowedUids(): array
    {
        if (! $this->is_active) {
            return [];
        }

        return $this->cards()
            ->where('cards.is_active', true)
            ->orderBy('cards.uid')
            ->pluck('cards.uid')
            ->all();
    }

    /**
     * Penanda versi data /sync: berubah setiap kali daftar kartu atau pengaturan pintu berubah.
     */
    public function syncEtag(): string
    {
        return '"'.substr(hash('sha256', json_encode([
            'is_active' => $this->is_active,
            'unlock_seconds' => $this->unlock_seconds,
            'uids' => $this->allowedUids(),
        ], JSON_THROW_ON_ERROR)), 0, 32).'"';
    }

    public function matchesSyncEtag(?string $candidates): bool
    {
        if ($candidates === null || trim($candidates) === '') {
            return false;
        }

        $etag = $this->syncEtag();

        foreach (explode(',', $candidates) as $candidate) {
            $normalized = trim($candidate);

            if (str_starts_with($normalized, 'W/')) {
                $normalized = substr($normalized, 2);
            }

            if ($normalized === $etag || $normalized === '*') {
                return true;
            }
        }

        return false;
    }

    public function needsAttention(): bool
    {
        if ($this->last_sync_at === null) {
            return true;
        }

        return $this->last_sync_at->lt(now()->subHours(48));
    }
}
