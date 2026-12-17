<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = ['field_id', 'name', 'slug', 'description', 'meta_title', 'meta_description'];

    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    public function units(): HasMany
    {
        return $this->topics();
    }

    public function mcqs(): HasMany
    {
        return $this->hasMany(Mcq::class);
    }

    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(PracticeTest::class, 'test_subject');
    }
}
