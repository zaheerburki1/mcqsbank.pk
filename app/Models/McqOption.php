<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McqOption extends Model
{
    protected $fillable = ['mcq_id', 'label', 'text', 'position', 'is_correct'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    public function mcq(): BelongsTo
    {
        return $this->belongsTo(Mcq::class);
    }
}
