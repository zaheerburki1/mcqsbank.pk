<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttemptQuestion extends Model
{
    protected $fillable = ['test_attempt_id', 'mcq_id', 'position', 'question_snapshot', 'marks_available'];

    protected function casts(): array
    {
        return ['marks_available' => 'decimal:2'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(TestAttempt::class, 'test_attempt_id');
    }

    public function mcq(): BelongsTo
    {
        return $this->belongsTo(Mcq::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(AttemptQuestionOption::class)->orderBy('position');
    }

    public function answer(): HasOne
    {
        return $this->hasOne(AttemptAnswer::class);
    }
}
