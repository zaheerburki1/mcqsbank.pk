<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Field extends Model
{
    protected $fillable = ['name', 'slug', 'description'];
    public function subjects(): HasMany { return $this->hasMany(Subject::class); }
    public function mcqs(): HasMany { return $this->hasMany(Mcq::class); }
}
