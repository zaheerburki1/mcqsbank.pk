<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subject extends Model
{
    protected $fillable = ['field_id', 'name', 'slug', 'description'];
    public function field(): BelongsTo { return $this->belongsTo(Field::class); }
    public function mcqs(): HasMany { return $this->hasMany(Mcq::class); }
    public function units(): HasMany { return $this->hasMany(Unit::class); }
}
