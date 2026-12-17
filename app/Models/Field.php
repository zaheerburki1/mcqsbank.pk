<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Field extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'meta_title', 'meta_description'];

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }
}
