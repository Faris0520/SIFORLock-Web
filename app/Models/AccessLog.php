<?php

namespace App\Models;

use Database\Factories\AccessLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['door_id', 'card_uid', 'granted', 'reason', 'accessed_at'])]
class AccessLog extends Model
{
    public $timestamps = false;

    /** @use HasFactory<AccessLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
            'accessed_at' => 'datetime',
        ];
    }

    public function door(): BelongsTo
    {
        return $this->belongsTo(Door::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class, 'card_uid', 'uid');
    }
}
