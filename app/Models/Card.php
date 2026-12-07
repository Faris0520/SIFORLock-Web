<?php

namespace App\Models;

use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['uid', 'holder_name', 'is_active'])]
class Card extends Model
{
    public const UPDATED_AT = null;

    /** @use HasFactory<CardFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function normalizeUid(string $uid): string
    {
        return strtoupper(str_replace([':', '-', ' '], '', $uid));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function uid(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => self::normalizeUid($value),
        );
    }

    public function doors(): BelongsToMany
    {
        return $this->belongsToMany(Door::class, 'door_access');
    }
}
