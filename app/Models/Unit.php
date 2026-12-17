<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $table = 'topics';

    protected $fillable = ['subject_id', 'name', 'slug', 'description'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function mcqs(): HasMany
    {
        return $this->hasMany(Mcq::class, 'topic_id');
    }
}
