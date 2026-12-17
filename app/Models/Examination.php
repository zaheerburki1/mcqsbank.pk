<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examination extends Model
{
    protected $fillable = ['name', 'slug', 'description'];
    public function mcqs(): HasMany { return $this->hasMany(Mcq::class); }
}
