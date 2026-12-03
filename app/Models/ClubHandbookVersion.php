<?php

namespace App\Models;

use Database\Factories\ClubHandbookVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['club_id', 'editor_id', 'version', 'markdown', 'is_imported'])]
class ClubHandbookVersion extends Model
{
    /** @use HasFactory<ClubHandbookVersionFactory> */
    use HasFactory;

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    protected function casts(): array
    {
        return [
            'is_imported' => 'boolean',
        ];
    }
}
