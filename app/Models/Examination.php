<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examination extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'meta_title', 'meta_description'];

    public function mcqs(): BelongsToMany
    {
        return $this->belongsToMany(Mcq::class)->withPivot(['exam_year'])->withTimestamps();
    }

    public function tests(): HasMany
    {
        return $this->hasMany(PracticeTest::class);
    }
}
