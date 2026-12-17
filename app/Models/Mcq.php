<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mcq extends Model
{
    protected $fillable = ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'explanation', 'field_id', 'subject_id', 'unit_id', 'examination_id', 'published'];
    protected function casts(): array { return ['published' => 'boolean']; }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function field(): BelongsTo { return $this->belongsTo(Field::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Unit::class); }
    public function examination(): BelongsTo { return $this->belongsTo(Examination::class); }
}
