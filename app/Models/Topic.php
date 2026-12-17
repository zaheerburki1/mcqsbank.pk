<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    use HasFactory;

    protected $fillable = ['subject_id', 'name', 'slug', 'description', 'meta_title', 'meta_description'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function mcqs(): HasMany
    {
        return $this->hasMany(Mcq::class);
    }

    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(PracticeTest::class, 'test_topic');
    }
}
